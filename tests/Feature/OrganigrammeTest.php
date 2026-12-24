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

test('le departement finances ne reprend pas les equipes des autres departements', function () {
    $user = superAdminOrganigramme();
    $dga = collaborateurOrganigramme('DgaFinances', ['departement' => null, 'matricule' => 'T-ORG-DGA']);
    $chefIt = collaborateurOrganigramme('ChefItFin', ['departement' => null, 'n_plus_1_id' => $dga->id, 'matricule' => 'T-ORG-CIT']);
    collaborateurOrganigramme('AgentItFin', ['departement' => null, 'n_plus_1_id' => $chefIt->id, 'matricule' => 'T-ORG-AIT']);
    collaborateurOrganigramme('ComptaFin', ['departement' => null, 'n_plus_1_id' => $dga->id, 'matricule' => 'T-ORG-CPT']);
    $direction = \App\Models\Direction::query()->create(['nom' => 'SUPPORT', 'actif' => true, 'responsable_id' => $dga->id]);
    $finances = Departement::query()->create([
        'nom' => 'FINANCES',
        'actif' => true,
        'direction_id' => $direction->id,
        'direction' => 'SUPPORT',
        'responsable_departement_id' => $dga->id,
    ]);
    Departement::query()->create([
        'nom' => 'IT',
        'actif' => true,
        'direction_id' => $direction->id,
        'direction' => 'SUPPORT',
        'responsable_departement_id' => $chefIt->id,
    ]);

    $this->withoutVite()
        ->actingAs($user)
        ->get(route('departements.show', $finances))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('tableau.kpis.collaborateurs', 2)
            ->where('tableau.hierarchie.racine.prenom', 'DgaFinances')
            ->where('tableau.hierarchie.racine.equipe', 1)
            ->where('tableau.hierarchie.racine.enfants.0.prenom', 'ComptaFin')
            ->has('tableau.hierarchie.racine.enfants', 1)
            ->has('tableau.hierarchie.choix', 2)
        );

    $this->withoutVite()
        ->actingAs($user)
        ->get(route('directions.show', $direction))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('tableau.kpis.collaborateurs', 4)
            ->where('tableau.enfants.0.nom', 'FINANCES')
            ->where('tableau.enfants.0.effectif', 2)
            ->where('tableau.enfants.1.nom', 'IT')
            ->where('tableau.enfants.1.effectif', 2)
        );
});

test('le departement compte l equipe du responsable meme sans departement renseigne', function () {
    $user = superAdminOrganigramme();
    $chef = collaborateurOrganigramme('Chef', ['departement' => null, 'fonction' => 'Responsable IT']);
    collaborateurOrganigramme('Mareme', ['departement' => null, 'n_plus_1_id' => $chef->id]);
    collaborateurOrganigramme('Parti', [
        'departement' => 'IT',
        'date_sortie' => now()->subMonth()->toDateString(),
    ]);
    $departement = Departement::query()->create([
        'nom' => 'IT',
        'actif' => true,
        'responsable_departement_id' => $chef->id,
    ]);

    $this->withoutVite()
        ->actingAs($user)
        ->get(route('departements.show', $departement))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('tableau.kpis.collaborateurs', 2)
            ->where('tableau.indicateurs_cles.0.valeur', 2)
            ->where('tableau.hierarchie.racine.prenom', 'Chef')
            ->where('tableau.hierarchie.racine.enfants.0.prenom', 'Mareme')
        );
});

test('le departement rh compte le metier capital humain et sa performance', function () {
    $user = superAdminOrganigramme();
    $responsable = collaborateurOrganigramme('Raky', ['departement' => null, 'fonction' => null]);
    $assistant = collaborateurOrganigramme('Moustapha', [
        'departement' => null,
        'fonction' => 'Assistant(e) Capital Humain',
        'n_plus_1_id' => null,
    ]);
    collaborateurOrganigramme('HorsRh', ['departement' => null, 'fonction' => 'Caissier(e)']);
    $departement = Departement::query()->create([
        'nom' => 'RH',
        'actif' => true,
        'responsable_departement_id' => $responsable->id,
    ]);
    \App\Models\ProfilEvaluation::query()->create([
        'profil_id' => $assistant->id,
        'annee' => now()->year,
        'note_finale' => '6.24',
        'positionnement' => 'Piliers-',
        'statut_evaluation' => 'approuve',
    ]);

    $this->withoutVite()
        ->actingAs($user)
        ->get(route('departements.show', $departement))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('tableau.kpis.collaborateurs', 2)
            ->where('tableau.kpis.performance', 6.2)
            ->where('tableau.evaluations.0.prenom', 'Moustapha')
            ->where('tableau.evaluations.0.note', '6.24')
        );
});

test('le metier dont le n+1 est hors departement apparait sous le responsable', function () {
    $user = superAdminOrganigramme();
    $dga = collaborateurOrganigramme('Khadidiatou', ['departement' => 'DIRECTION', 'fonction' => 'Directeur Général Adjoint']);
    $responsable = collaborateurOrganigramme('Raky', ['departement' => null, 'fonction' => null]);
    $directrice = collaborateurOrganigramme('Racky', [
        'departement' => null,
        'fonction' => 'Directrice Capital Humain',
        'n_plus_1_id' => $dga->id,
    ]);
    $assistant = collaborateurOrganigramme('Moustapha', [
        'departement' => null,
        'fonction' => 'Assistant(e) Capital Humain',
        'n_plus_1_id' => $directrice->id,
    ]);
    $departement = Departement::query()->create([
        'nom' => 'RH',
        'actif' => true,
        'responsable_departement_id' => $responsable->id,
    ]);

    $this->withoutVite()
        ->actingAs($user)
        ->get(route('departements.show', $departement))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('tableau.hierarchie.racine.prenom', 'Raky')
            ->where('tableau.hierarchie.racine.enfants.0.prenom', 'Racky')
            ->where('tableau.hierarchie.racine.enfants.0.enfants.0.prenom', 'Moustapha')
            ->where('tableau.hierarchie.orphelins', [])
            ->where('tableau.hierarchie.racine.enfants.0.id', $directrice->id)
            ->where('tableau.hierarchie.racine.enfants.0.enfants.0.id', $assistant->id)
        );
});

test('la liste des departements compte l equipe du responsable', function () {
    $user = superAdminOrganigramme();
    $chef = collaborateurOrganigramme('ChefListe', ['departement' => null]);
    collaborateurOrganigramme('AgentListe', ['departement' => null, 'n_plus_1_id' => $chef->id]);
    collaborateurOrganigramme('PartiListe', [
        'departement' => 'AUDIT LISTE',
        'date_sortie' => now()->subMonth()->toDateString(),
    ]);
    Departement::query()->create([
        'nom' => 'AUDIT LISTE',
        'actif' => true,
        'responsable_departement_id' => $chef->id,
    ]);

    $this->withoutVite()
        ->actingAs($user)
        ->get(route('departements.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('departements/Index')
            ->where('departements.data', function ($departements) {
                $ligne = collect($departements)->firstWhere('nom', 'AUDIT LISTE');

                return $ligne !== null && (int) $ligne['profils_count'] === 2;
            })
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
            ->where('tableau.kpis.collaborateurs', 3)
            ->where('tableau.indicateurs_cles.0.libelle', 'Nombre total')
            ->where('tableau.indicateurs_cles.0.valeur', 3)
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
            ->where('tableau.effectif_mensuel.11.valeur', 3)
            ->where('tableau.effectif_mensuel.11.cdi', 1)
            ->where('tableau.effectif_mensuel.11.cdd', 1)
            ->where('tableau.effectif_mensuel.11.stage', 0)
            ->where('tableau.hierarchie.racine.equipe', 2)
            ->where('tableau.hierarchie.racine.enfants.0.prenom', 'Chef')
            ->where('tableau.hierarchie.racine.enfants.0.enfants.0.prenom', 'Agent')
            ->has('tableau.hierarchie.choix', 3)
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
    test()->withoutVite()->actingAs($it)->get(route('departements.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('directions.0.id', 0)
            ->where('directions.0.nom', 'GENERALE')
        );
});

test('le superadmin peut administrer les departements', function () {
    $superAdmin = superAdminOrganigramme();

    test()->withoutVite()->actingAs($superAdmin)->get(route('departements.index', ['vue' => 'administration']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('peutGerer', true));
    test()->withoutVite()->actingAs($superAdmin)->get(route('departements.create'))
        ->assertOk();
    test()->withoutVite()->actingAs($superAdmin)->get(route('directions.create'))
        ->assertOk();
    test()->withoutVite()->actingAs($superAdmin)->get(route('users.index'))
        ->assertOk();
    test()->withoutVite()->actingAs($superAdmin)->get(route('roles.index'))
        ->assertOk();
});

test('un departement peut etre rattache a la direction generale', function () {
    test()->seed(RoleSeeder::class);
    $it = User::factory()->withoutTwoFactor()->create(['is_active' => true, 'must_change_password' => false]);
    $it->roles()->attach(Role::query()->where('slug', 'it')->value('id'));
    $responsable = collaborateurOrganigramme('ChefGenerale', ['matricule' => 'T-ORG-GEN']);
    $direction = \App\Models\Direction::query()->create(['nom' => 'EXPLOITATION', 'actif' => true, 'responsable_id' => $responsable->id]);
    $departement = Departement::query()->create([
        'nom' => 'CONFORMITE',
        'actif' => true,
        'direction_id' => $direction->id,
        'direction' => 'EXPLOITATION',
        'responsable_departement_id' => $responsable->id,
    ]);

    $this->withoutVite()
        ->actingAs($it)
        ->get(route('departements.edit', $departement))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('directions.0.nom', 'GENERALE')
            ->where('departement.direction_id', $direction->id)
        );

    $this->actingAs($it)
        ->put(route('departements.update', $departement), [
            'nom' => 'CONFORMITE',
            'direction_id' => 0,
            'description' => 'Direction conformite',
            'actif' => 'actif',
            'responsable_departement_id' => $responsable->id,
        ])
        ->assertRedirect(route('departements.index'));

    expect($departement->fresh()->direction_id)->toBeNull()
        ->and($departement->fresh()->direction)->toBe('GENERALE');

    $this->withoutVite()
        ->actingAs($it)
        ->get(route('directions.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('directionGenerale.departements.0.nom', 'CONFORMITE')
        );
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

test('l organigramme relie les departements et les personnes a leur direction', function () {
    test()->seed(RoleSeeder::class);
    $drh = User::factory()->withoutTwoFactor()->create(['is_active' => true, 'must_change_password' => false]);
    $drh->roles()->attach(Role::query()->where('slug', 'responsable_rh')->value('id'));

    $dg = collaborateurOrganigramme('Dg', ['fonction' => 'Directeur Général Filiale', 'matricule' => 'T-ORG-DG']);
    $directeur = collaborateurOrganigramme('Directrice', ['fonction' => 'Directrice Support', 'n_plus_1_id' => $dg->id, 'matricule' => 'T-ORG-DIR']);
    $office = collaborateurOrganigramme('Office', ['fonction' => 'Office Manager Direction Générale', 'n_plus_1_id' => $dg->id, 'matricule' => 'T-ORG-OFF']);
    $direction = \App\Models\Direction::query()->create(['nom' => 'SUPPORT', 'actif' => true, 'responsable_id' => $directeur->id]);
    Departement::query()->create([
        'nom' => 'IT',
        'actif' => true,
        'direction_id' => $direction->id,
        'direction' => 'SUPPORT',
        'responsable_departement_id' => $directeur->id,
    ]);
    $direct = Departement::query()->create(['nom' => 'CONTROLE PERMANENT', 'actif' => true]);

    $this->withoutVite()
        ->actingAs($drh)
        ->get(route('directions.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('directionGenerale.responsable', 'Dg Test')
            ->where('directionGenerale.responsable_id', $dg->id)
            ->where('directionGenerale.directions.0.nom', 'SUPPORT')
            ->where('directionGenerale.directions.0.enfants.0.nom', 'IT')
            ->where('directionGenerale.directions.0.enfants.0.services', [])
            ->where('directionGenerale.departements.0.id', $direct->id)
            ->where('directionGenerale.departements.0.nom', 'CONTROLE PERMANENT')
            ->has('directionGenerale.assistants', 1)
            ->where('directionGenerale.assistants.0.id', $office->id)
            ->where('directionGenerale.assistants.0.nom', 'Office Test')
            ->where('directionGenerale.directions.0.agences', [])
            ->missing('directionGenerale.rattaches')
        );
});

test('l organigramme garde les services sous leur departement', function () {
    $user = superAdminOrganigramme();
    $chef = collaborateurOrganigramme('ChefCredit', ['matricule' => 'T-ORG-CRD']);
    $chefService = collaborateurOrganigramme('ChefRisque', ['matricule' => 'T-ORG-RSQ']);
    $direction = \App\Models\Direction::query()->create(['nom' => 'CREDIT', 'actif' => true, 'responsable_id' => $chef->id]);
    $departement = Departement::query()->create([
        'nom' => 'CREDIT/RISQUE',
        'actif' => true,
        'direction_id' => $direction->id,
        'direction' => 'CREDIT',
        'responsable_departement_id' => $chef->id,
    ]);
    $service = \App\Models\Service::query()->create([
        'nom' => 'RISQUE',
        'actif' => true,
        'departement_id' => $departement->id,
        'responsable_id' => $chefService->id,
    ]);

    $this->withoutVite()
        ->actingAs($user)
        ->get(route('directions.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('directionGenerale.directions.0.enfants.0.nom', 'CREDIT/RISQUE')
            ->where('directionGenerale.directions.0.enfants.0.services.0.id', $service->id)
            ->where('directionGenerale.directions.0.enfants.0.services.0.nom', 'RISQUE')
            ->where('directionGenerale.directions.0.enfants.0.services.0.responsable', 'ChefRisque Test')
        );
});

test('les agences sont rattachees a la direction exploitation', function () {
    $user = superAdminOrganigramme();
    $chef = collaborateurOrganigramme('ChefExploit', ['matricule' => 'T-ORG-EXP']);
    $chefAgence = collaborateurOrganigramme('ChefAgence', ['matricule' => 'T-ORG-AGC', 'site' => 'Bourguiba']);
    $direction = \App\Models\Direction::query()->create(['nom' => 'EXPLOITATION', 'actif' => true, 'responsable_id' => $chef->id]);
    $agence = \App\Models\Agence::query()->create([
        'nom' => 'Bourguiba',
        'actif' => true,
        'chef_agence_id' => $chefAgence->id,
    ]);

    $this->withoutVite()
        ->actingAs($user)
        ->get(route('directions.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('directionGenerale.directions.0.nom', 'EXPLOITATION')
            ->where('directionGenerale.directions.0.agences.0.id', $agence->id)
            ->where('directionGenerale.directions.0.agences.0.nom', 'Bourguiba')
            ->where('directionGenerale.directions.0.agences.0.responsable', 'ChefAgence Test')
        );

    $this->withoutVite()
        ->actingAs($user)
        ->get(route('directions.show', $direction))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('tableau.structure.libelle_enfants', 'Départements et agences')
            ->where('tableau.enfants.0.type', 'Agence')
            ->where('tableau.enfants.0.nom', 'Bourguiba')
            ->where('tableau.kpis.collaborateurs', 2)
        );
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

test('une direction compte aussi l equipe du departement et les agences', function () {
    $user = superAdminOrganigramme();
    $responsable = collaborateurOrganigramme('ChefRisque', ['departement' => null, 'direction' => null, 'matricule' => 'T-ORG-RIS']);
    collaborateurOrganigramme('Analyste', ['departement' => null, 'direction' => null, 'n_plus_1_id' => $responsable->id, 'matricule' => 'T-ORG-ANA']);
    collaborateurOrganigramme('Agence', ['departement' => null, 'direction' => null, 'site' => 'Bourguiba', 'matricule' => 'T-ORG-BOU']);
    $credit = \App\Models\Direction::query()->create(['nom' => 'CREDIT', 'actif' => true, 'responsable_id' => $responsable->id]);
    $exploitation = \App\Models\Direction::query()->create(['nom' => 'EXPLOITATION', 'actif' => true]);
    Departement::query()->create([
        'nom' => 'CREDIT/RISQUE',
        'actif' => true,
        'direction_id' => $credit->id,
        'direction' => 'CREDIT',
        'responsable_departement_id' => $responsable->id,
    ]);
    \App\Models\Agence::query()->create(['nom' => 'Bourguiba', 'actif' => true]);

    $this->withoutVite()
        ->actingAs($user)
        ->get(route('directions.show', $credit))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('tableau.kpis.collaborateurs', 2));

    $this->withoutVite()
        ->actingAs($user)
        ->get(route('directions.show', $exploitation))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('tableau.kpis.collaborateurs', 1));
});

test('le directeur de credit reste dans sa direction meme au siege', function () {
    $user = superAdminOrganigramme();
    $dg = collaborateurOrganigramme('DgCredit', [
        'matricule' => 'T-ORG-DGC',
        'fonction' => 'Directeur Général Filiale',
        'departement' => null,
        'site' => 'SIEGE',
    ]);
    $directeur = collaborateurOrganigramme('DirCredit', [
        'matricule' => 'T-ORG-DCR',
        'fonction' => 'Directeur Crédit',
        'departement' => null,
        'site' => 'SIEGE',
        'n_plus_1_id' => $dg->id,
    ]);
    collaborateurOrganigramme('AnalysteCredit', [
        'matricule' => 'T-ORG-ANC',
        'fonction' => 'Analyste Crédit',
        'departement' => null,
        'site' => 'SIEGE',
        'n_plus_1_id' => $directeur->id,
    ]);
    $credit = \App\Models\Direction::query()->create(['nom' => 'CREDIT', 'actif' => true, 'responsable_id' => $directeur->id]);
    \App\Models\Direction::query()->create(['nom' => 'EXPLOITATION', 'actif' => true]);
    \App\Models\Agence::query()->create(['nom' => 'SIEGE', 'actif' => true]);

    $this->withoutVite()
        ->actingAs($user)
        ->get(route('directions.show', $credit))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->where('tableau.kpis.collaborateurs', 2));
});

test('la liste des agences regroupe les doublons de casse et compte les presents', function () {
    $user = superAdminOrganigramme();
    \App\Models\Agence::query()->create(['nom' => 'Bourguiba', 'code_agent' => '502', 'actif' => true]);
    \App\Models\Agence::query()->create(['nom' => 'BOURGUIBA', 'actif' => true]);
    collaborateurOrganigramme('SurPlace', ['site' => 'Bourguiba']);
    collaborateurOrganigramme('Importe', ['site' => 'BOURGUIBA']);
    collaborateurOrganigramme('PartiAgence', [
        'site' => 'BOURGUIBA',
        'date_sortie' => now()->subMonth()->toDateString(),
    ]);

    $this->withoutVite()
        ->actingAs($user)
        ->get(route('agences.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('agences/Index')
            ->where('agences.total', 1)
            ->where('agences.data.0.nom', 'Bourguiba')
            ->where('agences.data.0.profils_count', 2)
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
            ->where('tableau.structure.parent.nom', 'IT')
            ->where('tableau.structure.parent.href', '/departements/'.$departement->id)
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
