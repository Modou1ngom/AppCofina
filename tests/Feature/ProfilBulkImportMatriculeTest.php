<?php

use App\Models\Profil;
use App\Services\ProfilBulkImportService;

test('l import conserve le matricule existant 803 meme si le fichier indique M0803', function () {
    $profil = Profil::query()->create([
        'matricule' => '803',
        'prenom' => 'Dieynaba',
        'nom' => 'BA',
        'email' => 'ancienne.dieynaba@cofina.test',
        'statut' => 'actif',
    ]);

    $result = app(ProfilBulkImportService::class)->process(
        [
            ['BA', 'Dieynaba', 'M0803', '803', 'dieynaba.ba@cofinacorp.com'],
        ],
        [
            'nom' => 0,
            'prenom' => 1,
            'matricule' => 2,
            'matricule_sirh' => 3,
            'email' => 4,
        ],
        0,
        null,
    );

    $profil->refresh();

    expect($result['updated'])->toBe(1)
        ->and($result['created'])->toBe(0)
        ->and($profil->matricule)->toBe('803')
        ->and($profil->matricule_sirh)->toBe('803')
        ->and($profil->email)->toBe('dieynaba.ba@cofinacorp.com')
        ->and(Profil::query()->count())->toBe(1);
});

test('l import prend en charge les colonnes etendues du dossier', function () {
    $manager = Profil::query()->create([
        'matricule' => 'M0100',
        'prenom' => 'Marie',
        'nom' => 'Martin',
        'email' => 'marie.martin.import@cofina.test',
        'statut' => 'actif',
    ]);

    $result = app(ProfilBulkImportService::class)->process(
        [[
            'Dupont',
            'Jean',
            'M2001',
            'jean.dupont.import@cofina.test',
            'SUPPORT',
            'IT',
            'Sénégal',
            'Dakar',
            'Présentiel',
            'jean.perso@gmail.com',
            'DIR-IT',
            'M0100',
            '01/06/2024',
        ]],
        [
            'nom' => 0,
            'prenom' => 1,
            'matricule' => 2,
            'email' => 3,
            'direction' => 4,
            'departement' => 5,
            'pays' => 6,
            'ville' => 7,
            'mode_travail' => 8,
            'email_personnel' => 9,
            'code_poste' => 10,
            'n_plus_1_matricule' => 11,
            'date_derniere_affectation' => 12,
        ],
        0,
        null,
    );

    $profil = Profil::query()->where('matricule', 'M2001')->first();

    expect($result['created'])->toBe(1)
        ->and($profil)->not->toBeNull()
        ->and($profil->direction)->toBe('SUPPORT')
        ->and($profil->departement)->toBe('IT')
        ->and($profil->pays)->toBe('Sénégal')
        ->and($profil->ville)->toBe('Dakar')
        ->and($profil->mode_travail)->toBe('presentiel')
        ->and($profil->email_personnel)->toBe('jean.perso@gmail.com')
        ->and($profil->code_poste)->toBe('DIR-IT')
        ->and($profil->n_plus_1_id)->toBe($manager->id)
        ->and($profil->date_derniere_affectation?->format('Y-m-d'))->toBe('2024-06-01');
});

test('un ancien matricule reste inchange quand l e-mail correspond', function () {
    $profil = Profil::query()->create([
        'matricule' => 'M0007',
        'prenom' => 'Dieynaba',
        'nom' => 'BA',
        'email' => 'dieynaba.ba@cofinacorp.com',
        'statut' => 'actif',
    ]);

    app(ProfilBulkImportService::class)->process(
        [
            ['BA', 'Dieynaba', 'M0803', '803', 'dieynaba.ba@cofinacorp.com'],
        ],
        [
            'nom' => 0,
            'prenom' => 1,
            'matricule' => 2,
            'matricule_sirh' => 3,
            'email' => 4,
        ],
        0,
        null,
    );

    $profil->refresh();

    expect($profil->matricule)->toBe('M0007')
        ->and($profil->matricule_sirh)->toBe('803')
        ->and(Profil::query()->count())->toBe(1);
});

test('un nouveau profil garde le matricule ecrit dans le fichier', function () {
    $result = app(ProfilBulkImportService::class)->process(
        [
            ['BA', 'Dieynaba', '803', 'dieynaba.ba@cofinacorp.com'],
        ],
        [
            'nom' => 0,
            'prenom' => 1,
            'matricule' => 2,
            'email' => 3,
        ],
        0,
        null,
    );

    $profil = Profil::query()->where('email', 'dieynaba.ba@cofinacorp.com')->first();

    expect($result['created'])->toBe(1)
        ->and($profil)->not->toBeNull()
        ->and($profil->matricule)->toBe('803');
});

test('l import sans matricule ne remplace pas le matricule d un profil existant', function () {
    $profil = Profil::query()->create([
        'matricule' => 'M0142',
        'prenom' => 'Awa',
        'nom' => 'DIOP',
        'email' => 'awa.diop@cofina.test',
        'statut' => 'actif',
    ]);

    app(ProfilBulkImportService::class)->process(
        [
            ['DIOP', 'Awa', 'awa.diop@cofina.test', 'Comptable'],
        ],
        [
            'nom' => 0,
            'prenom' => 1,
            'email' => 2,
            'fonction' => 3,
        ],
        0,
        null,
    );

    $profil->refresh();

    expect($profil->matricule)->toBe('M0142')
        ->and($profil->fonction)->toBe('Comptable')
        ->and(Profil::query()->count())->toBe(1);
});

test('le poste rec est enregistre comme fonction', function () {
    $result = app(ProfilBulkImportService::class)->process(
        [
            ['NDIAYE', 'Mamadou Lamine', 'M0822', 'Responsable Conformité Filiale'],
        ],
        [
            'nom' => 0,
            'prenom' => 1,
            'matricule' => 2,
            'poste_rec' => 3,
        ],
        0,
        null,
    );

    $profil = Profil::query()->where('matricule', 'M0822')->first();

    expect($result['created'])->toBe(1)
        ->and($profil)->not->toBeNull()
        ->and($profil->poste_rec)->toBe('Responsable Conformité Filiale')
        ->and($profil->fonction)->toBe('Responsable Conformité Filiale');
});
