<?php

use App\Models\Agence;
use App\Models\Departement;
use App\Models\Direction;
use App\Models\Filiale;
use App\Models\Profil;
use App\Models\ProfilEvaluation;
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
test('le responsable d une direction et d un departement voit le tableau de la direction', function () {
    test()->seed(RoleSeeder::class);

    $user = User::factory()->withoutTwoFactor()->create([
        'email' => 'dga.support.test@cofina.test',
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $filiale = Filiale::query()->create(['nom' => 'Cofina Support', 'actif' => true]);
    $responsable = Profil::query()->create([
        'filiale_id' => $filiale->id,
        'matricule' => 'T-SUP-DGA',
        'prenom' => 'Khadidiatou',
        'nom' => 'Diouf',
        'email' => $user->email,
        'statut' => 'actif',
        'fonction' => 'Directeur Général Adjoint',
        'date_entree' => now()->subYears(4)->toDateString(),
    ]);
    $direction = Direction::query()->create([
        'nom' => 'SUPPORT',
        'actif' => true,
        'responsable_id' => $responsable->id,
    ]);
    Departement::query()->create([
        'nom' => 'FINANCES',
        'actif' => true,
        'direction_id' => $direction->id,
        'responsable_departement_id' => $responsable->id,
    ]);

    $this->withoutVite()
        ->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('DashboardStructure')
            ->where('tableau.structure.nom', 'SUPPORT')
            ->where('tableau.structure.type', 'direction')
            ->missing('structures')
            ->missing('structureCourante')
        );
});

test('le responsable voit la performance de son departement sans les salaires', function () {
    $user = User::factory()->withoutTwoFactor()->create([
        'email' => 'responsable.conformite@cofina.test',
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $filiale = Filiale::query()->create(['nom' => 'Cofina Conformite', 'actif' => true]);
    $responsable = Profil::query()->create([
        'filiale_id' => $filiale->id,
        'matricule' => 'T-CONF-RESP',
        'prenom' => 'Mamadou Lamine',
        'nom' => 'Ndiaye',
        'email' => $user->email,
        'statut' => 'actif',
        'fonction' => 'Responsable Conformité Filiale',
        'date_entree' => now()->subYears(3)->toDateString(),
    ]);
    $agent = Profil::query()->create([
        'filiale_id' => $filiale->id,
        'matricule' => 'T-CONF-1',
        'prenom' => 'El Hadji Moussa',
        'nom' => 'Ba',
        'email' => 'moussa.conformite@cofina.test',
        'statut' => 'actif',
        'n_plus_1_id' => $responsable->id,
        'date_entree' => now()->subYear()->toDateString(),
    ]);
    $departement = Departement::query()->create([
        'nom' => 'CONFORMITE',
        'actif' => true,
        'responsable_departement_id' => $responsable->id,
    ]);
    ProfilEvaluation::query()->create([
        'profil_id' => $agent->id,
        'annee' => now()->year,
        'statut_evaluation' => 'approuve',
        'note_finale' => '16',
        'positionnement' => 'Talent',
    ]);
    $autre = Profil::query()->create([
        'filiale_id' => $filiale->id,
        'matricule' => 'T-CONF-AUTRE',
        'prenom' => 'Awa',
        'nom' => 'Autre',
        'email' => 'autre.conformite@cofina.test',
        'statut' => 'actif',
        'departement' => 'AUDIT',
        'date_entree' => now()->subYear()->toDateString(),
    ]);
    $audit = Departement::query()->create([
        'nom' => 'AUDIT',
        'actif' => true,
    ]);
    ProfilEvaluation::query()->create([
        'profil_id' => $autre->id,
        'annee' => now()->year,
        'note_finale' => '4',
    ]);

    $this->withoutVite()
        ->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('DashboardStructure')
            ->where('tableau.structure.nom', 'CONFORMITE')
            ->where('tableau.peut_voir_performance', true)
            ->where('tableau.peut_voir_salaire', false)
            ->where('tableau.kpis.performance', 16)
            ->where('tableau.evaluations.0.prenom', 'El Hadji Moussa')
            ->where('tableau.evaluations.0.note', '16')
        );

    $horsEntite = app(\App\Support\StructureTableau::class)->pourDepartement($audit, $user, now()->year);

    expect($horsEntite['peut_voir_performance'])->toBeFalse()
        ->and($horsEntite['evaluations'])->toHaveCount(0)
        ->and($departement->responsable_departement_id)->toBe($responsable->id);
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

test('le filtre mois annee recalcule les effectifs globaux a la fin de periode', function () {
    test()->seed(RoleSeeder::class);

    $user = User::factory()->withoutTwoFactor()->create([
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $user->roles()->attach(Role::query()->where('slug', 'responsable_rh')->value('id'));

    $moisPrecedent = now()->copy()->subMonthNoOverflow()->startOfMonth();

    Profil::query()->create([
        'matricule' => 'T-PERIODE-OLD',
        'prenom' => 'Awa',
        'nom' => 'ANCIENNE',
        'email' => 'awa.periode.old@cofina.test',
        'statut' => 'actif',
        'type_contrat' => 'CDI',
        'genre' => 'Femme',
        'date_naissance' => $moisPrecedent->copy()->subYears(30)->toDateString(),
        'date_embauche' => $moisPrecedent->copy()->subYears(4)->toDateString(),
        'date_entree' => $moisPrecedent->copy()->subYears(4)->toDateString(),
    ]);
    Profil::query()->create([
        'matricule' => 'T-PERIODE-NEW',
        'prenom' => 'Ibrahima',
        'nom' => 'NOUVEAU',
        'email' => 'ibrahima.periode.new@cofina.test',
        'statut' => 'actif',
        'type_contrat' => 'CDD',
        'genre' => 'Homme',
        'date_naissance' => now()->subYears(28)->toDateString(),
        'date_embauche' => now()->startOfMonth()->toDateString(),
        'date_entree' => now()->startOfMonth()->toDateString(),
    ]);

    $this->withoutVite()
        ->actingAs($user)
        ->get(route('dashboard', [
            'mois' => $moisPrecedent->month,
            'annee' => $moisPrecedent->year,
        ]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('DashboardRh')
            ->where('tableau.effectifs_globaux.total', 1)
            ->where('tableau.effectifs_globaux.contrats.0.valeur', 1)
            ->where('tableau.effectifs_globaux.contrats.1.valeur', 0)
            ->where('tableau.effectifs_globaux.genres.f', 1)
            ->where('tableau.effectifs_globaux.genres.h', 0)
            ->where('tableau.graphiques.categories.total', 1)
            ->where('tableau.effectifs_globaux.contrats.0.href', '/profils?contrat_rh=CDI&au='.$moisPrecedent->copy()->endOfMonth()->toDateString())
        );

    $this->withoutVite()
        ->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('DashboardRh')
            ->where('tableau.effectifs_globaux.total', 2)
            ->where('tableau.effectifs_globaux.contrats.0.valeur', 1)
            ->where('tableau.effectifs_globaux.contrats.1.valeur', 1)
        );

    $this->withoutVite()
        ->actingAs($user)
        ->get('/profils?contrat_rh=CDI&au='.$moisPrecedent->copy()->endOfMonth()->toDateString())
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('profils/Index')
            ->has('profils.data', 1)
            ->where('profils.data.0.matricule', 'T-PERIODE-OLD')
        );
});

test('l effectif par direction suit les departements et les agences', function () {
    test()->seed(RoleSeeder::class);

    $user = User::factory()->withoutTwoFactor()->create([
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $user->roles()->attach(Role::query()->where('slug', 'responsable_rh')->value('id'));

    $credit = Direction::query()->create(['nom' => 'CREDIT', 'actif' => true]);
    $exploitation = Direction::query()->create(['nom' => 'EXPLOITATION', 'actif' => true]);
    $support = Direction::query()->create(['nom' => 'SUPPORT', 'actif' => true]);

    $responsableCredit = Profil::query()->create([
        'matricule' => 'T-DIR-CR',
        'prenom' => 'Marie',
        'nom' => 'RISQUE',
        'email' => 'marie.risque@cofina.test',
        'statut' => 'actif',
        'date_entree' => now()->subYear()->toDateString(),
    ]);
    $responsableRh = Profil::query()->create([
        'matricule' => 'T-DIR-RH',
        'prenom' => 'Racky',
        'nom' => 'RH',
        'email' => 'racky.rh@cofina.test',
        'statut' => 'actif',
        'date_entree' => now()->subYear()->toDateString(),
    ]);
    $analysteCredit = Profil::query()->create([
        'matricule' => 'T-DIR-AN',
        'prenom' => 'Bilaly',
        'nom' => 'CREDIT',
        'email' => 'bilaly.credit@cofina.test',
        'statut' => 'actif',
        'n_plus_1_id' => $responsableCredit->id,
        'date_entree' => now()->subYear()->toDateString(),
    ]);
    Profil::query()->create([
        'matricule' => 'T-DIR-RH2',
        'prenom' => 'Awa',
        'nom' => 'CAPITAL',
        'email' => 'awa.capital@cofina.test',
        'statut' => 'actif',
        'fonction' => 'Chargée Capital Humain',
        'date_entree' => now()->subYear()->toDateString(),
    ]);
    Profil::query()->create([
        'matricule' => 'T-DIR-AG',
        'prenom' => 'Omar',
        'nom' => 'AGENCE',
        'email' => 'omar.agence@cofina.test',
        'statut' => 'actif',
        'site' => 'Bourguiba',
        'date_entree' => now()->subYear()->toDateString(),
    ]);
    $responsableDg = Profil::query()->create([
        'matricule' => 'T-DIR-DG',
        'prenom' => 'Mamadou',
        'nom' => 'CONFORMITE',
        'email' => 'mamadou.conformite@cofina.test',
        'statut' => 'actif',
        'date_entree' => now()->subYear()->toDateString(),
    ]);

    Departement::query()->create([
        'nom' => 'CREDIT/RISQUE',
        'direction_id' => $credit->id,
        'direction' => 'CREDIT',
        'actif' => true,
        'responsable_departement_id' => $responsableCredit->id,
    ]);
    Departement::query()->create([
        'nom' => 'RH',
        'direction_id' => $support->id,
        'direction' => 'SUPPORT',
        'actif' => true,
        'responsable_departement_id' => $responsableRh->id,
    ]);
    Departement::query()->create([
        'nom' => 'CONFORMITE',
        'direction_id' => null,
        'direction' => 'GENERALE',
        'actif' => true,
        'responsable_departement_id' => $responsableDg->id,
    ]);
    Agence::query()->create([
        'nom' => 'Bourguiba',
        'code_agent' => 'BG-1',
        'actif' => true,
    ]);

    $this->withoutVite()
        ->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('DashboardRh')
            ->where('tableau.graphiques.directions.lignes', function ($lignes) {
                $parLibelle = collect($lignes)->mapWithKeys(fn ($ligne) => [$ligne['libelle'] => $ligne['valeur']]);

                return $parLibelle['CREDIT'] === 2
                    && $parLibelle['SUPPORT'] === 2
                    && $parLibelle['EXPLOITATION'] === 1
                    && $parLibelle['Direction Générale'] === 1
                    && ! $parLibelle->has('Sans direction');
            })
            ->where('tableau.graphiques.directions.note', null)
        );
});

test('le siege ne bascule pas le directeur credit et la direction generale vers exploitation', function () {
    test()->seed(RoleSeeder::class);

    $user = User::factory()->withoutTwoFactor()->create([
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $user->roles()->attach(Role::query()->where('slug', 'responsable_rh')->value('id'));

    $credit = Direction::query()->create(['nom' => 'CREDIT', 'actif' => true]);
    Direction::query()->create(['nom' => 'EXPLOITATION', 'actif' => true]);

    $dg = Profil::query()->create([
        'matricule' => 'T-DIR-DG2',
        'prenom' => 'Bolivien',
        'nom' => 'DG',
        'email' => 'bolivien.dg@cofina.test',
        'statut' => 'actif',
        'fonction' => 'Directeur Général Filiale',
        'site' => 'SIEGE',
        'date_entree' => now()->subYear()->toDateString(),
    ]);
    $directeurCredit = Profil::query()->create([
        'matricule' => 'T-DIR-DC',
        'prenom' => 'Edgard',
        'nom' => 'CREDIT',
        'email' => 'edgard.credit@cofina.test',
        'statut' => 'actif',
        'fonction' => 'Directeur Crédit',
        'site' => 'SIEGE',
        'n_plus_1_id' => $dg->id,
        'date_entree' => now()->subYear()->toDateString(),
    ]);
    Profil::query()->create([
        'matricule' => 'T-DIR-AC',
        'prenom' => 'Awa',
        'nom' => 'ANALYSTE',
        'email' => 'awa.analyste@cofina.test',
        'statut' => 'actif',
        'fonction' => 'Analyste Crédit',
        'site' => 'SIEGE',
        'n_plus_1_id' => $directeurCredit->id,
        'date_entree' => now()->subYear()->toDateString(),
    ]);
    Profil::query()->create([
        'matricule' => 'T-DIR-OM',
        'prenom' => 'Coura',
        'nom' => 'OFFICE',
        'email' => 'coura.office@cofina.test',
        'statut' => 'actif',
        'fonction' => 'Office Manager Direction Générale',
        'site' => 'SIEGE',
        'n_plus_1_id' => $dg->id,
        'date_entree' => now()->subYear()->toDateString(),
    ]);
    $credit->update(['responsable_id' => $directeurCredit->id]);
    Agence::query()->create([
        'nom' => 'SIEGE',
        'code_agent' => 'SG-1',
        'actif' => true,
    ]);

    $this->withoutVite()
        ->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('DashboardRh')
            ->where('tableau.graphiques.directions.lignes', function ($lignes) {
                $parLibelle = collect($lignes)->mapWithKeys(fn ($ligne) => [$ligne['libelle'] => $ligne['valeur']]);

                return $parLibelle['CREDIT'] === 2
                    && $parLibelle['Direction Générale'] === 2
                    && ($parLibelle['EXPLOITATION'] ?? 0) === 0
                    && ! $parLibelle->has('Sans direction');
            })
        );
});
