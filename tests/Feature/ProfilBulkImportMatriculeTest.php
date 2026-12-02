<?php

use App\Models\Profil;
use App\Services\ProfilBulkImportService;

test('un matricule numerique 803 est remplace par M0803 a l import', function () {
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
        ->and($profil->matricule)->toBe('M0803')
        ->and($profil->matricule_sirh)->toBe('803')
        ->and($profil->email)->toBe('dieynaba.ba@cofinacorp.com');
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
        ->and($profil->mode_travail)->toBe('Présentiel')
        ->and($profil->email_personnel)->toBe('jean.perso@gmail.com')
        ->and($profil->code_poste)->toBe('DIR-IT')
        ->and($profil->n_plus_1_id)->toBe($manager->id)
        ->and($profil->date_derniere_affectation?->format('Y-m-d'))->toBe('2024-06-01');
});

test('un ancien matricule est remplace par M0803 quand l e-mail correspond', function () {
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

    expect($profil->matricule)->toBe('M0803')
        ->and($profil->matricule_sirh)->toBe('803')
        ->and(Profil::query()->count())->toBe(1);
});
