<?php

use App\Models\Departement;
use App\Models\Profil;
use App\Models\ProfilMouvement;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;

function superAdminOrganigramme(): User
{
    test()->seed(RoleSeeder::class);

    $user = User::factory()->withoutTwoFactor()->create([
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $user->roles()->attach(Role::query()->where('slug', 'super_admin')->value('id'));

    return $user;
}

function collaborateurOrganigramme(string $prenom, array $overrides = []): Profil
{
    return Profil::query()->create(array_merge([
        'matricule' => 'T-ORG-'.$prenom,
        'prenom' => $prenom,
        'nom' => 'Test',
        'email' => strtolower($prenom).'.org@cofina.test',
        'fonction' => 'Agent',
        'departement' => 'IT',
        'statut' => 'actif',
        'date_entree' => now()->subYear()->toDateString(),
    ], $overrides));
}

test('l organigramme du departement suit le n+1 des collaborateurs', function () {
    $user = superAdminOrganigramme();
    $chef = collaborateurOrganigramme('Chef', ['fonction' => 'Responsable IT']);
    $manager = collaborateurOrganigramme('Manager', ['n_plus_1_id' => $chef->id]);
    collaborateurOrganigramme('Agent', ['n_plus_1_id' => $manager->id]);
    collaborateurOrganigramme('Seul');
    $departement = Departement::query()->create(['nom' => 'IT', 'actif' => true, 'responsable_departement_id' => $chef->id]);

    $this->withoutVite()
        ->actingAs($user)
        ->get(route('departements.show', $departement))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('departements/Show')
            ->where('tableau.hierarchie.racine.id', $chef->id)
            ->where('tableau.hierarchie.racine.equipe', 2)
            ->where('tableau.hierarchie.racine.enfants.0.id', $manager->id)
            ->where('tableau.hierarchie.racine.enfants.0.enfants.0.prenom', 'Agent')
            ->has('tableau.hierarchie.orphelins', 1)
            ->where('tableau.hierarchie.orphelins.0.prenom', 'Seul')
            ->where('tableau.hierarchie.peut_definir', true)
            ->has('tableau.agenda')
            ->missing('tableau.a_traiter')
            ->where('tableau.composition.total', 4)
            ->missing('tableau.indicateurs')
        );
});

test('l organigramme descend sous les membres meme hors de la structure', function () {
    $user = superAdminOrganigramme();
    $directrice = collaborateurOrganigramme('Directrice', ['departement' => null, 'direction' => 'SUPPORT', 'type_contrat' => 'CDI', 'genre' => 'Femme']);
    $chef = collaborateurOrganigramme('Chef', ['n_plus_1_id' => $directrice->id, 'type_contrat' => 'CDD', 'genre' => 'Homme']);
    collaborateurOrganigramme('Agent', ['n_plus_1_id' => $chef->id]);
    $direction = \App\Models\Direction::query()->create(['nom' => 'SUPPORT', 'actif' => true, 'responsable_id' => $directrice->id]);
    $chef->update(['direction' => 'SUPPORT']);

    $this->withoutVite()
        ->actingAs($user)
        ->get(route('directions.show', $direction))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('tableau.kpis.collaborateurs', 2)
            ->where('tableau.indicateurs_cles.0.libelle', 'Nombre total')
            ->where('tableau.indicateurs_cles.0.valeur', 2)
            ->where('tableau.indicateurs_cles.0.femmes', 1)
            ->where('tableau.indicateurs_cles.0.hommes', 1)
            ->where('tableau.indicateurs_cles.1.libelle', 'CDI')
            ->where('tableau.indicateurs_cles.1.femmes', 1)
            ->where('tableau.indicateurs_cles.1.hommes', 0)
            ->where('tableau.indicateurs_cles.2.libelle', 'CDD')
            ->where('tableau.indicateurs_cles.2.femmes', 0)
            ->where('tableau.indicateurs_cles.2.hommes', 1)
            ->where('tableau.indicateurs_cles.3.libelle', 'Stage')
            ->where('tableau.indicateurs_cles.3.femmes', 0)
            ->where('tableau.indicateurs_cles.3.hommes', 0)
            ->has('tableau.indicateurs_cles', 4)
            ->where('tableau.effectif_mensuel.11.valeur', 2)
            ->where('tableau.effectif_mensuel.11.cdi', 1)
            ->where('tableau.effectif_mensuel.11.cdd', 1)
            ->where('tableau.effectif_mensuel.11.stage', 0)
            ->where('tableau.hierarchie.racine.equipe', 2)
            ->where('tableau.hierarchie.racine.enfants.0.prenom', 'Chef')
            ->where('tableau.hierarchie.racine.enfants.0.enfants.0.prenom', 'Agent')
            ->has('tableau.hierarchie.choix', 2)
        );
});

test('l administration des departements est reservee a lit', function () {
    test()->seed(RoleSeeder::class);
    $rh = User::factory()->withoutTwoFactor()->create(['is_active' => true, 'must_change_password' => false]);
    $rh->roles()->attach(Role::query()->where('slug', 'rh')->value('id'));
    $it = User::factory()->withoutTwoFactor()->create(['is_active' => true, 'must_change_password' => false]);
    $it->roles()->attach(Role::query()->where('slug', 'it')->value('id'));

    test()->withoutVite()->actingAs($rh)->get(route('departements.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('peutGerer', false));
    test()->actingAs($rh)->get(route('departements.create'))->assertForbidden();

    test()->withoutVite()->actingAs($it)->get(route('departements.index', ['vue' => 'administration']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('peutGerer', true));
    test()->withoutVite()->actingAs($it)->get(route('departements.create'))->assertOk();
});

test('le drh consulte chaque direction et departement sans pouvoir les modifier', function () {
    test()->seed(RoleSeeder::class);
    $drh = User::factory()->withoutTwoFactor()->create(['is_active' => true, 'must_change_password' => false]);
    $drh->roles()->attach(Role::query()->where('slug', 'responsable_rh')->value('id'));

    $chef = collaborateurOrganigramme('Chef');
    collaborateurOrganigramme('Agent', ['n_plus_1_id' => $chef->id]);
    $direction = \App\Models\Direction::query()->create(['nom' => 'SUPPORT', 'actif' => true, 'responsable_id' => $chef->id]);
    $departement = Departement::query()->create(['nom' => 'IT', 'actif' => true, 'direction_id' => $direction->id, 'direction' => 'SUPPORT', 'responsable_departement_id' => $chef->id]);

    $this->withoutVite()->actingAs($drh)->get(route('directions.index'))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('peutGerer', false));
    $this->withoutVite()->actingAs($drh)->get(route('directions.show', $direction))->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('peutModifier', false));
    $this->withoutVite()->actingAs($drh)->get(route('departements.show', $departement))->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('tableau.kpis.collaborateurs', 2)
            ->where('tableau.hierarchie.racine.enfants.0.prenom', 'Agent')
        );

    $this->actingAs($drh)->get(route('directions.edit', $direction))->assertForbidden();
    $this->actingAs($drh)->get(route('departements.create'))->assertForbidden();
    $this->actingAs($drh)->delete(route('departements.destroy', $departement))->assertForbidden();
});

test('une direction liste ses departements avec leur responsable', function () {
    $user = superAdminOrganigramme();
    $chef = collaborateurOrganigramme('ChefDept', ['fonction' => 'Responsable IT', 'matricule' => 'T-ORG-RESP']);
    $direction = \App\Models\Direction::query()->create(['nom' => 'SUPPORT', 'actif' => true, 'responsable_id' => $chef->id]);
    Departement::query()->create([
        'nom' => 'IT',
        'actif' => true,
        'direction_id' => $direction->id,
        'direction' => 'SUPPORT',
        'responsable_departement_id' => $chef->id,
    ]);

    $this->withoutVite()
        ->actingAs($user)
        ->get(route('directions.show', $direction))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('tableau.enfants.0.nom', 'IT')
            ->where('tableau.enfants.0.responsable.prenom', 'ChefDept')
            ->where('tableau.enfants.0.responsable.nom', 'Test')
            ->where('tableau.enfants.0.responsable.matricule', 'T-ORG-RESP')
            ->where('tableau.enfants.0.responsable.fonction', 'Responsable IT')
        );
});

test('une direction compte les collaborateurs de ses departements rattaches', function () {
    $user = superAdminOrganigramme();
    $directrice = collaborateurOrganigramme('Directrice', ['departement' => null, 'direction' => 'SUPPORT']);
    collaborateurOrganigramme('Informaticien', ['departement' => 'IT']);
    collaborateurOrganigramme('Comptable', ['departement' => 'FINANCES']);
    $direction = \App\Models\Direction::query()->create(['nom' => 'SUPPORT', 'actif' => true, 'responsable_id' => $directrice->id]);
    Departement::query()->create(['nom' => 'IT', 'actif' => true, 'direction_id' => $direction->id, 'direction' => 'SUPPORT']);
    Departement::query()->create(['nom' => 'FINANCES', 'actif' => true]);

    $this->withoutVite()
        ->actingAs($user)
        ->get(route('directions.show', $direction))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('tableau.kpis.collaborateurs', 2)
            ->where('tableau.enfants.0.effectif', 1)
        );
});

test('le n+1 se definit depuis l organigramme et refuse les boucles', function () {
    $user = superAdminOrganigramme();
    $chef = collaborateurOrganigramme('Chef');
    $agent = collaborateurOrganigramme('Agent', ['n_plus_1_id' => $chef->id]);
    $seul = collaborateurOrganigramme('Seul');

    $this->actingAs($user)
        ->post(route('profils.n-plus-1', $seul), ['n_plus_1_id' => $chef->id])
        ->assertSessionHasNoErrors();

    expect($seul->fresh()->n_plus_1_id)->toBe($chef->id)
        ->and(ProfilMouvement::query()->where('profil_id', $seul->id)->where('type', ProfilMouvement::TYPE_CHANGEMENT_POSTE)->exists())->toBeFalse();

    $this->actingAs($user)
        ->post(route('profils.n-plus-1', $chef), ['n_plus_1_id' => $agent->id])
        ->assertSessionHasErrors('n_plus_1_id');

    expect($chef->fresh()->n_plus_1_id)->toBeNull();
});

test('un service et une agence affichent le tableau de leur niveau', function () {
    $user = superAdminOrganigramme();
    $chef = collaborateurOrganigramme('ChefSvc', ['departement' => 'IT', 'site' => 'Support IT', 'type_contrat' => 'CDI', 'genre' => 'Femme']);
    collaborateurOrganigramme('AgentAgence', ['site' => 'Point test', 'type_contrat' => 'CDD', 'genre' => 'Homme']);
    $departement = Departement::query()->create(['nom' => 'IT', 'actif' => true]);
    $service = \App\Models\Service::query()->create([
        'nom' => 'Support IT',
        'departement_id' => $departement->id,
        'actif' => true,
        'responsable_id' => $chef->id,
    ]);
    $agence = \App\Models\Agence::query()->create([
        'nom' => 'Point test',
        'code_agent' => 'PT-1',
        'actif' => true,
        'chef_agence_id' => $chef->id,
        'departement_id' => $departement->id,
    ]);

    $this->withoutVite()->actingAs($user)->get(route('services.show', $service))->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('services/Show')
            ->where('tableau.structure.type', 'service')
            ->where('tableau.kpis.collaborateurs', 1)
            ->where('tableau.indicateurs_cles.1.libelle', 'CDI')
            ->where('tableau.indicateurs_cles.1.valeur', 1)
            ->where('tableau.indicateurs_cles.1.femmes', 1)
        );

    $this->withoutVite()->actingAs($user)->get(route('agences.show', $agence))->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('agences/Show')
            ->where('tableau.structure.type', 'agence')
            ->where('tableau.kpis.collaborateurs', 1)
            ->where('tableau.indicateurs_cles.2.libelle', 'CDD')
            ->where('tableau.indicateurs_cles.2.valeur', 1)
            ->where('tableau.indicateurs_cles.2.hommes', 1)
        );
});
