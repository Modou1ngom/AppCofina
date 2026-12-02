<?php

use App\Models\Departement;
use App\Models\Filiale;
use App\Models\Profil;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = User::factory()->withoutTwoFactor()->create([
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertStatus(200);
});

test('le responsable rh voit le tableau de bord rh branche sur les profils', function () {
    test()->seed(RoleSeeder::class);

    $user = User::factory()->withoutTwoFactor()->create([
        'name' => 'Awa THIAM',
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $user->roles()->attach(Role::query()->where('slug', 'responsable_rh')->value('id'));

    Profil::query()->create([
        'matricule' => 'T-TB-CDD',
        'prenom' => 'Awa',
        'nom' => 'DIALLO',
        'email' => 'awa.tb.cdd@cofina.test',
        'statut' => 'actif',
        'type_contrat' => 'CDD',
        'entite' => 'COFINA',
        'direction' => 'EXPLOITATION',
        'ville' => 'DAKAR',
        'date_entree' => now()->subMonths(3)->toDateString(),
        'date_fin_contrat' => now()->addDays(12)->toDateString(),
    ]);

    $this->withoutVite()
        ->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('DashboardRh')
            ->where('tableau.titre', 'Tableau de bord RH')
            ->where('tableau.prenom', 'Awa')
            ->has('tableau.alertes', 5)
            ->where('tableau.alertes.1.compte', 1)
            ->where('tableau.alertes.1.href', '/profils?alerte=cdd')
            ->where('tableau.alertes.3.cle', 'sorties')
            ->where('tableau.kpis.0.disponible', true)
            ->has('tableau.kpis', 5)
            ->where('tableau.kpis.4.cle', 'completude')
            ->where('tableau.kpis.4.sparkline', null)
            ->has('tableau.graphiques.ages')
            ->has('tableau.graphiques.anciennete')
            ->has('tableau.graphiques.nationalites')
            ->has('tableau.graphiques.front_back')
            ->has('tableau.graphiques.categories')
            ->has('tableau.graphiques.contrats_genre')
            ->missing('tableau.raccourcis')
        );
});

test('un collaborateur voit son tableau de bord personnel', function () {
    $user = User::factory()->withoutTwoFactor()->create([
        'name' => 'Awa Verif',
        'is_active' => true,
        'must_change_password' => false,
    ]);

    $profil = Profil::query()->create([
        'matricule' => 'T-TB-STAFF',
        'prenom' => 'Awa',
        'nom' => 'Verif',
        'email' => $user->email,
        'statut' => 'actif',
        'fonction' => 'Agent OPS',
        'type_contrat' => 'CDI',
        'entite' => 'COFINA',
        'direction' => 'EXPLOITATION',
        'site' => 'Parcelles',
        'date_entree' => '2026-03-03',
    ]);

    $this->withoutVite()
        ->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('DashboardStaff')
            ->where('tableau.titre', 'Tableau de bord')
            ->where('tableau.fiche.prenom', 'Awa')
            ->where('tableau.fiche.fonction', 'Agent OPS')
            ->where('tableau.fiche.href', '/profils/'.$profil->id)
            ->where('tableau.fiche.contrat', 'CDI')
            ->where('tableau.habilitations.total', 0)
            ->missing('statsProfils')
        );
});

test('un administrateur it ne voit pas le tableau de bord rh', function () {
    test()->seed(RoleSeeder::class);

    $user = User::factory()->withoutTwoFactor()->create([
        'name' => 'Modou NGOM',
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $user->roles()->attach(Role::query()->where('slug', 'admin')->value('id'));
    $user->roles()->attach(Role::query()->where('slug', 'it')->value('id'));

    $this->withoutVite()
        ->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Dashboard')
            ->missing('tableau.alertes')
        );
});

test('un collaborateur rh voit le tableau de bord rh', function () {
    test()->seed(RoleSeeder::class);

    $user = User::factory()->withoutTwoFactor()->create([
        'name' => 'Raky NDOYE',
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $user->roles()->attach(Role::query()->where('slug', 'rh')->value('id'));

    $this->withoutVite()
        ->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('DashboardRh')
            ->where('tableau.titre', 'Tableau de bord RH')
            ->where('tableau.prenom', 'Raky')
        );
});

test('le responsable d un departement voit le tableau de bord de son departement', function () {
    test()->seed(RoleSeeder::class);

    $user = User::factory()->withoutTwoFactor()->create([
        'name' => 'Amadou Mar Diop',
        'email' => 'amadou.test@cofina.test',
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $user->roles()->attach(Role::query()->where('slug', 'admin')->value('id'));
    $filiale = Filiale::query()->create(['nom' => 'Cofina IT', 'actif' => true]);
    $user->filiales()->attach($filiale->id);

    $responsable = Profil::query()->create([
        'filiale_id' => $filiale->id,
        'matricule' => 'T-IT-RESP',
        'prenom' => 'Amadou Mar',
        'nom' => 'Diop',
        'email' => $user->email,
        'statut' => 'actif',
        'fonction' => 'Responsable IT',
        'departement' => 'IT',
        'date_entree' => now()->subYears(2)->toDateString(),
    ]);
    Profil::query()->create([
        'filiale_id' => $filiale->id,
        'matricule' => 'T-IT-AGENT',
        'prenom' => 'Awa',
        'nom' => 'Sow',
        'email' => 'awa.it@cofina.test',
        'statut' => 'actif',
        'departement' => 'IT',
        'date_entree' => now()->subYear()->toDateString(),
    ]);
    Departement::query()->create([
        'nom' => 'IT',
        'actif' => true,
        'responsable_departement_id' => $responsable->id,
    ]);

    $this->withoutVite()
        ->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('DashboardStructure')
            ->where('tableau.structure.nom', 'IT')
            ->where('tableau.responsable.id', $responsable->id)
            ->where('tableau.kpis.collaborateurs', 2)
            ->where('peutVoirTableauRh', false)
        );

    $this->withoutVite()
        ->actingAs($user)
        ->get(route('dashboard', ['vue' => 'rh']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('DashboardStructure')
            ->where('tableau.structure.nom', 'IT')
        );
});
test('le tableau rh calcule ages anciennete et nationalites pour les cdi cdd', function () {
    test()->seed(RoleSeeder::class);

    $user = User::factory()->withoutTwoFactor()->create([
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $user->roles()->attach(Role::query()->where('slug', 'responsable_rh')->value('id'));

    Profil::query()->create([
        'matricule' => 'T-DEMO-1',
        'prenom' => 'Awa',
        'nom' => 'DIOP',
        'email' => 'awa.demo@cofina.test',
        'statut' => 'actif',
        'type_contrat' => 'CDI',
        'nationalite' => 'Sénégalaise',
        'date_naissance' => now()->subYears(30)->toDateString(),
        'date_embauche' => now()->subYears(3)->toDateString(),
        'date_entree' => now()->subYears(3)->toDateString(),
    ]);
    Profil::query()->create([
        'matricule' => 'T-DEMO-2',
        'prenom' => 'Ibrahima',
        'nom' => 'SOW',
        'email' => 'ibrahima.demo@cofina.test',
        'statut' => 'actif',
        'type_contrat' => 'CDD',
        'nationalite' => 'Togolaise',
        'date_naissance' => now()->subYears(22)->toDateString(),
        'date_embauche' => now()->subMonths(8)->toDateString(),
        'date_entree' => now()->subMonths(8)->toDateString(),
    ]);
    Profil::query()->create([
        'matricule' => 'T-DEMO-3',
        'prenom' => 'Stage',
        'nom' => 'Exclu',
        'email' => 'stage.demo@cofina.test',
        'statut' => 'actif',
        'type_contrat' => 'Stagiaire',
        'nationalite' => 'Ivoirienne',
        'date_naissance' => now()->subYears(40)->toDateString(),
        'date_entree' => now()->subYear()->toDateString(),
    ]);

    $this->withoutVite()
        ->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('DashboardRh')
            ->where('tableau.graphiques.ages.lignes.0.libelle', '< 25 ans')
            ->where('tableau.graphiques.ages.lignes.0.valeur', 1)
            ->where('tableau.graphiques.ages.lignes.1.libelle', '25-34 ans')
            ->where('tableau.graphiques.ages.lignes.1.valeur', 1)
            ->where('tableau.graphiques.nationalites.total', 2)
            ->where('tableau.graphiques.nationalites.lignes.0.libelle', 'Sénégalaise')
            ->where('tableau.graphiques.nationalites.lignes.0.valeur', 1)
            ->where('tableau.graphiques.anciennete.vide', false)
            ->where('tableau.graphiques.anciennete.segments.0.libelle', '< 2 ans')
            ->where('tableau.graphiques.anciennete.segments.0.valeur', 2)
            ->where('tableau.graphiques.anciennete.segments.1.libelle', '2 - 5 ans')
            ->where('tableau.graphiques.anciennete.segments.1.valeur', 1)
        );
});
