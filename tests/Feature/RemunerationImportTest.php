<?php

use App\Models\Filiale;
use App\Models\Profil;
use App\Models\ProfilRemuneration;
use App\Models\Role;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

function utilisateurResponsableRhSalaires(): User
{
    test()->seed(RoleSeeder::class);

    $user = User::factory()->withoutTwoFactor()->create([
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $user->roles()->attach(Role::query()->where('slug', 'responsable_rh')->value('id'));

    return $user;
}

function fichierSalaires(array $lignes, string $feuille = 'Worksheet'): string
{
    $classeur = new Spreadsheet();
    $classeur->getActiveSheet()->setTitle($feuille);
    $classeur->getActiveSheet()->fromArray($lignes);
    $chemin = tempnam(sys_get_temp_dir(), 'sal').'.xlsx';
    (new Xlsx($classeur))->save($chemin);

    return $chemin;
}

function envoyerSalaires(User $user, string $chemin, string $nom = 'salaires.xlsx')
{
    return test()->actingAs($user)->post(route('profils.remunerations.import.store'), [
        'file' => new UploadedFile($chemin, $nom, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true),
    ]);
}

test('le responsable rh importe les salaires par matricule sans le modifier', function () {
    $rh = utilisateurResponsableRhSalaires();
    $profil = Profil::query()->create([
        'matricule' => 'M0822',
        'prenom' => 'Mamadou Lamine',
        'nom' => 'Ndiaye',
        'email' => 'mamadou.ndiaye@cofina.test',
        'statut' => 'actif',
    ]);

    $chemin = fichierSalaires([
        ['Matricule', 'Prenom', 'Nom', 'Date d\'effet', 'Salaire brut', 'Salaire net', 'Salaire de base', 'Sursalaire', 'Motif'],
        ['822', 'Mamadou', 'Ndiaye', '01/01/2026', '450 000', '380000', 400000, 50000, 'Révision'],
        ['INCONNU', 'Inconnu', 'Personne', '01/01/2026', 100000, 80000, 100000, 0, 'Embauche'],
    ]);

    envoyerSalaires($rh, $chemin)->assertRedirect()->assertSessionHas('success');

    $profil->refresh();
    $salaire = ProfilRemuneration::query()->where('profil_id', $profil->id)->first();

    expect($profil->matricule)->toBe('M0822')
        ->and($salaire)->not->toBeNull()
        ->and($salaire->date_effet->toDateString())->toBe('2026-01-01')
        ->and((float) $salaire->nouveau_brut)->toBe(450000.0)
        ->and((float) $salaire->nouveau_net)->toBe(380000.0)
        ->and((float) $salaire->salaire_base)->toBe(400000.0)
        ->and((float) $salaire->sursalaire)->toBe(50000.0)
        ->and($salaire->motif)->toBe('revision')
        ->and(ProfilRemuneration::query()->count())->toBe(1);
});

test('sans colonne brut le salaire est la somme des composantes et un second import met a jour', function () {
    $rh = utilisateurResponsableRhSalaires();
    $profil = Profil::query()->create([
        'matricule' => 'M0100',
        'prenom' => 'Awa',
        'nom' => 'Diop',
        'email' => 'awa.diop.salaire@cofina.test',
        'statut' => 'actif',
    ]);

    $chemin = fichierSalaires([
        ['Matricule', 'Mois', 'Salaire de base', 'Sursalaire'],
        ['M0100', 'mars 2026', 300000, 20000],
    ]);
    envoyerSalaires($rh, $chemin)->assertRedirect();

    $chemin = fichierSalaires([
        ['Matricule', 'Mois', 'Salaire de base', 'Sursalaire'],
        ['M0100', 'mars 2026', 320000, 20000],
    ]);
    envoyerSalaires($rh, $chemin)->assertRedirect();

    $salaire = ProfilRemuneration::query()->where('profil_id', $profil->id)->first();

    expect(ProfilRemuneration::query()->count())->toBe(1)
        ->and((float) $salaire->nouveau_brut)->toBe(340000.0)
        ->and((float) $salaire->salaire_base)->toBe(320000.0)
        ->and($salaire->date_effet->toDateString())->toBe('2026-03-01')
        ->and($profil->fresh()->matricule)->toBe('M0100');
});

test('la page et le modele de salaires sont reserves a la remuneration', function () {
    $rh = utilisateurResponsableRhSalaires();

    test()->actingAs($rh)
        ->get(route('profils.remunerations.import'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('profils/RemunerationImport'));

    test()->actingAs($rh)
        ->get(route('profils.remunerations.modele'))
        ->assertOk()
        ->assertDownload('exemplaire_salaires.xlsx');

    test()->seed(RoleSeeder::class);
    $equipe = User::factory()->withoutTwoFactor()->create([
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $equipe->roles()->attach(Role::query()->where('slug', 'rh')->value('id'));

    test()->actingAs($equipe)
        ->get(route('profils.remunerations.import'))
        ->assertForbidden();
});

test('le fichier salaire de novembre est importe sans doubler le salaire de base', function () {
    Carbon::setTestNow('2026-12-18');

    $rh = utilisateurResponsableRhSalaires();
    $profil = Profil::query()->create([
        'matricule' => 'M0822',
        'prenom' => 'Mamadou',
        'nom' => 'Ndiaye',
        'email' => 'mamadou.fichier.salaire@cofina.test',
        'statut' => 'actif',
    ]);

    $chemin = fichierSalaires([
        ['Matricule', 'Nom', 'Prénom', 'Département', 'Date d\'embauche', 'Unité', 'Emploi occupé', 'Qualification', 'Salaire de base', 'Sursalaire', 'Salaire de Base', 'Ancienneté', 'Logement', 'Affectation', 'Interim', 'Pm Exceptionnelle', 'Commission', 'Caisse', 'Transport Imp.', '13 Mois', 'Gratif', 'Congés'],
        ['M0822', 'Ndiaye', 'Mamadou', 'IT', '15/03/2020', 'Siège', 'Analyste Support IT', 'Cadre', 300000, 50000, 350000, '10 000', 20000, 0, 0, 8000, 0, 0, 15000, 0, 0, 0],
    ], 'NOVEMBRE');

    envoyerSalaires($rh, $chemin, 'SALAIRE NOVEMBRE 2025.xlsx')
        ->assertRedirect()
        ->assertSessionHas('success');

    $salaire = ProfilRemuneration::query()->where('profil_id', $profil->id)->first();

    expect($profil->fresh()->matricule)->toBe('M0822')
        ->and($salaire->date_effet->toDateString())->toBe('2025-11-01')
        ->and($salaire->date_integration->toDateString())->toBe('2020-03-15')
        ->and($salaire->departement)->toBe('IT')
        ->and($salaire->unite)->toBe('Siège')
        ->and($salaire->emploi_occupe)->toBe('Analyste Support IT')
        ->and($salaire->qualification)->toBe('Cadre')
        ->and((float) $salaire->salaire_base)->toBe(300000.0)
        ->and((float) $salaire->sursalaire)->toBe(50000.0)
        ->and((float) $salaire->indemnite_anciennete)->toBe(10000.0)
        ->and((float) $salaire->logement)->toBe(20000.0)
        ->and((float) $salaire->prime_exceptionnelle)->toBe(8000.0)
        ->and((float) $salaire->transport_imposable)->toBe(15000.0)
        ->and((float) $salaire->nouveau_brut)->toBe(403000.0);

    test()->actingAs($rh)
        ->get(route('profils.show', $profil))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('profil.remunerations.0.departement', 'IT')
            ->where('profil.remunerations.0.composantes.0.libelle', 'Salaire de base')
            ->where('profil.remunerations.0.composantes.1.libelle', 'Sursalaire')
            ->where('profil.remunerations.0.composantes.2.libelle', 'Ancienneté')
        );

    Carbon::setTestNow();
});

test('un administrateur ne peut pas importer ni voir les salaires', function () {
    test()->seed(RoleSeeder::class);

    $admin = User::factory()->withoutTwoFactor()->create([
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $admin->roles()->attach(Role::query()->where('slug', 'admin')->value('id'));
    $filiale = Filiale::query()->create([
        'nom' => 'Cofina Admin Salaires',
        'actif' => true,
    ]);
    $admin->filiales()->attach($filiale->id);
    $profil = Profil::query()->create([
        'matricule' => 'M0900',
        'prenom' => 'Awa',
        'nom' => 'Diop',
        'statut' => 'actif',
        'filiale_id' => $filiale->id,
    ]);
    ProfilRemuneration::query()->create([
        'profil_id' => $profil->id,
        'date_effet' => '2026-11-01',
        'nouveau_brut' => 400000,
        'nouveau_net' => 300000,
        'motif' => 'embauche',
        'created_by' => $admin->id,
    ]);

    test()->actingAs($admin)
        ->get(route('profils.remunerations.import'))
        ->assertForbidden();

    test()->actingAs($admin)
        ->get(route('profils.performances.import'))
        ->assertForbidden();

    test()->actingAs($admin)
        ->get(route('profils.mouvements.index'))
        ->assertForbidden();

    test()->actingAs($admin)
        ->get(route('profils.show', $profil))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('profil.remunerations', [])
            ->where('etapes', fn ($etapes) => collect($etapes)->pluck('key')->doesntContain('remuneration'))
        );
});
