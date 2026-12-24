<?php

use App\Models\Filiale;
use App\Models\Profil;
use App\Models\ProfilParcours;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

function utilisateurResponsableRhParcours(): User
{
    test()->seed(RoleSeeder::class);

    $user = User::factory()->withoutTwoFactor()->create([
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $user->roles()->attach(Role::query()->where('slug', 'responsable_rh')->value('id'));

    return $user;
}

function fichierParcours(array $lignes): string
{
    $classeur = new Spreadsheet();
    $classeur->getActiveSheet()->setTitle('Parcours collaborateurs');
    $classeur->getActiveSheet()->fromArray($lignes);
    $chemin = tempnam(sys_get_temp_dir(), 'parc').'.xlsx';
    (new Xlsx($classeur))->save($chemin);

    return $chemin;
}

function enteteParcours(): array
{
    $colonnes = [
        'N°',
        'Matricule',
        'Prénom',
        'Nom',
        'Poste actuel',
        'Département',
        'Date début',
        'Date fin',
    ];

    for ($rang = 1; $rang <= 6; $rang++) {
        $colonnes[] = 'Poste antérieur '.$rang;
        $colonnes[] = 'Date début '.$rang;
        $colonnes[] = 'Date fin '.$rang;
    }

    return $colonnes;
}

test('le responsable rh importe les parcours par matricule sans le modifier', function () {
    $rh = utilisateurResponsableRhParcours();
    $profil = Profil::query()->create([
        'matricule' => 'M0024',
        'prenom' => 'Cheikh Ahmed Tidiane',
        'nom' => 'Ndiaye',
        'email' => 'cheikh.ndiaye@cofina.test',
        'fonction' => 'Directeur Grands Comptes Filiale',
        'statut' => 'actif',
    ]);

    $ligne = array_fill(0, 26, '');
    $ligne[0] = 1;
    $ligne[1] = 'M0024';
    $ligne[2] = 'Autre';
    $ligne[3] = 'Nom';
    $ligne[4] = 'Directeur Grands Comptes';
    $ligne[5] = 'Exploitation mésofinance';
    $ligne[6] = '01/04/2025';
    $ligne[8] = 'Directeur des Opérations';
    $ligne[9] = '01/10/2024';
    $ligne[10] = '31/03/2025';

    $chemin = fichierParcours([
        enteteParcours(),
        $ligne,
        ['2', 'M0999', 'Inconnu', 'Personne', 'Poste', 'Dept', '01/01/2020', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', '', ''],
    ]);

    $this->actingAs($rh)
        ->post(route('profils.parcours.import.store'), [
            'file' => new UploadedFile($chemin, 'Parcours_collaborateurs_Cofina_Batch 1.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true),
        ])
        ->assertRedirect(route('profils.parcours.index'))
        ->assertSessionHas('success');

    $profil->refresh();
    $etapes = ProfilParcours::query()->where('profil_id', $profil->id)->orderBy('rang')->get();

    expect($profil->matricule)->toBe('M0024')
        ->and($profil->prenom)->toBe('Cheikh Ahmed Tidiane')
        ->and($profil->nom)->toBe('Ndiaye')
        ->and($profil->fonction)->toBe('Directeur Grands Comptes')
        ->and($profil->departement)->toBe('Exploitation mésofinance')
        ->and($etapes)->toHaveCount(2)
        ->and($etapes[0]->poste)->toBe('Directeur Grands Comptes')
        ->and($etapes[0]->date_debut->toDateString())->toBe('2025-04-01')
        ->and($etapes[0]->date_fin)->toBeNull()
        ->and($etapes[1]->poste)->toBe('Directeur des Opérations')
        ->and($etapes[1]->date_fin->toDateString())->toBe('2025-03-31')
        ->and(Profil::query()->where('matricule', 'M0999')->exists())->toBeFalse();

    $this->actingAs($rh)
        ->get(route('profils.parcours.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('profils/Parcours/Index')
            ->where('parcours.data.0.matricule', 'M0024')
            ->where('parcours.data.0.poste_actuel', 'Directeur Grands Comptes')
            ->where('parcours.data.0.poste_1', 'Directeur des Opérations')
            ->where('parcours.data.0.date_debut', '01/04/2025')
        );

    $this->actingAs($rh)
        ->get(route('profils.show', $profil))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('profil.parcours.0.poste', 'Directeur Grands Comptes')
            ->where('profil.parcours.1.poste', 'Directeur des Opérations')
        );
});

test('un second import remplace le parcours du collaborateur', function () {
    $rh = utilisateurResponsableRhParcours();
    $profil = Profil::query()->create([
        'matricule' => 'M0023',
        'prenom' => 'Cheikh',
        'nom' => 'Ndiaye',
        'statut' => 'actif',
    ]);

    $premiere = array_fill(0, 26, '');
    $premiere[1] = 'M0023';
    $premiere[4] = 'Analyste Support IT (L1)';
    $premiere[5] = 'Technologie & Produit';
    $premiere[6] = '09/12/2013';
    $premiere[8] = 'Technicien';
    $premiere[9] = '01/01/2012';
    $premiere[10] = '08/12/2013';

    $seconde = array_fill(0, 26, '');
    $seconde[1] = 'M0023';
    $seconde[4] = 'Analyste Support IT (L2)';
    $seconde[5] = 'Technologie & Produit';
    $seconde[6] = '01/01/2024';

    $this->actingAs($rh)->post(route('profils.parcours.import.store'), [
        'file' => new UploadedFile(fichierParcours([enteteParcours(), $premiere]), 'parcours.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true),
    ])->assertRedirect();

    $this->actingAs($rh)->post(route('profils.parcours.import.store'), [
        'file' => new UploadedFile(fichierParcours([enteteParcours(), $seconde]), 'parcours.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true),
    ])->assertRedirect()->assertSessionHas('success');

    $etapes = ProfilParcours::query()->where('profil_id', $profil->id)->orderBy('rang')->get();

    expect($etapes)->toHaveCount(1)
        ->and($etapes[0]->poste)->toBe('Analyste Support IT (L2)')
        ->and($profil->fresh()->matricule)->toBe('M0023');
});

test('un administrateur ne peut pas voir ni importer les parcours', function () {
    test()->seed(RoleSeeder::class);

    $admin = User::factory()->withoutTwoFactor()->create([
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $admin->roles()->attach(Role::query()->where('slug', 'admin')->value('id'));
    $filiale = Filiale::query()->create([
        'nom' => 'Cofina Admin Parcours',
        'actif' => true,
    ]);
    $admin->filiales()->attach($filiale->id);

    $this->actingAs($admin)
        ->get(route('profils.parcours.index'))
        ->assertForbidden();

    $this->actingAs($admin)
        ->get(route('profils.parcours.import'))
        ->assertForbidden();

    $this->actingAs($admin)
        ->get(route('profils.parcours.export'))
        ->assertForbidden();
});

test('le responsable rh exporte les parcours au format du fichier d import', function () {
    $rh = utilisateurResponsableRhParcours();
    $profil = Profil::query()->create([
        'matricule' => 'M0024',
        'prenom' => 'Cheikh Ahmed Tidiane',
        'nom' => 'Ndiaye',
        'statut' => 'actif',
    ]);
    \App\Models\ProfilParcours::query()->create([
        'profil_id' => $profil->id,
        'rang' => 0,
        'poste' => 'Directeur Grands Comptes',
        'departement' => 'Exploitation mésofinance',
        'date_debut' => '2025-04-01',
    ]);
    \App\Models\ProfilParcours::query()->create([
        'profil_id' => $profil->id,
        'rang' => 1,
        'poste' => 'Directeur des Opérations',
        'date_debut' => '2024-10-01',
        'date_fin' => '2025-03-31',
    ]);

    $this->actingAs($rh)
        ->get(route('profils.parcours.export'))
        ->assertOk()
        ->assertDownload('parcours_collaborateurs.xlsx');
});

test('le responsable rh peut telecharger l exemplaire des parcours', function () {
    $rh = utilisateurResponsableRhParcours();

    $this->actingAs($rh)
        ->get(route('profils.parcours.modele'))
        ->assertOk()
        ->assertDownload('exemplaire_parcours.xlsx');
});

test('le responsable rh ouvre la page d import des parcours', function () {
    $rh = utilisateurResponsableRhParcours();

    $this->actingAs($rh)
        ->get(route('profils.parcours.import'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('profils/Parcours/Import'));
});
