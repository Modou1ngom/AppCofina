<?php

use App\Models\Departement;
use App\Models\Filiale;
use App\Models\Profil;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;

test('un admin sans departement sur la fiche peut ouvrir la creation', function () {
    test()->seed(RoleSeeder::class);

    $filiale = Filiale::query()->create(['nom' => 'Cofina habilitation', 'actif' => true]);
    $user = User::factory()->withoutTwoFactor()->create([
        'email' => 'admin.habilitation@cofina.test',
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $user->roles()->attach(Role::query()->where('slug', 'admin')->value('id'));
    $user->filiales()->attach($filiale->id);
    Profil::query()->create([
        'filiale_id' => $filiale->id,
        'matricule' => 'T-HAB-ADM',
        'prenom' => 'Modou',
        'nom' => 'Admin',
        'email' => $user->email,
        'statut' => 'actif',
        'departement' => null,
        'date_entree' => now()->subYear()->toDateString(),
    ]);
    Profil::query()->create([
        'filiale_id' => $filiale->id,
        'matricule' => 'T-HAB-COL',
        'prenom' => 'Awa',
        'nom' => 'Collegue',
        'email' => 'awa.habilitation@cofina.test',
        'statut' => 'actif',
        'date_entree' => now()->subYear()->toDateString(),
    ]);

    $this->withoutVite()
        ->actingAs($user)
        ->get(route('habilitations.select-beneficiary'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('habilitations/SelectBeneficiary')
            ->has('subordonnes', 2)
        );
});

test('un collaborateur sans departement sur la fiche cree depuis son rattachement', function () {
    test()->seed(RoleSeeder::class);

    $filiale = Filiale::query()->create(['nom' => 'Cofina IT habilitation', 'actif' => true]);
    $chef = Profil::query()->create([
        'filiale_id' => $filiale->id,
        'matricule' => 'T-HAB-CHEF',
        'prenom' => 'Amadou',
        'nom' => 'Chef',
        'email' => 'chef.habilitation@cofina.test',
        'statut' => 'actif',
        'departement' => 'IT',
        'date_entree' => now()->subYears(2)->toDateString(),
    ]);
    Departement::query()->create([
        'nom' => 'IT',
        'actif' => true,
        'responsable_departement_id' => $chef->id,
    ]);

    $user = User::factory()->withoutTwoFactor()->create([
        'email' => 'agent.habilitation@cofina.test',
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $agent = Profil::query()->create([
        'filiale_id' => $filiale->id,
        'matricule' => 'T-HAB-AGT',
        'prenom' => 'Fatou',
        'nom' => 'Agent',
        'email' => $user->email,
        'statut' => 'actif',
        'departement' => null,
        'n_plus_1_id' => $chef->id,
        'date_entree' => now()->subYear()->toDateString(),
    ]);
    $collegue = Profil::query()->create([
        'filiale_id' => $filiale->id,
        'matricule' => 'T-HAB-IT',
        'prenom' => 'Moussa',
        'nom' => 'Support',
        'email' => 'moussa.habilitation@cofina.test',
        'statut' => 'actif',
        'departement' => null,
        'n_plus_1_id' => $chef->id,
        'date_entree' => now()->subYear()->toDateString(),
    ]);
    Profil::query()->create([
        'filiale_id' => $filiale->id,
        'matricule' => 'T-HAB-HORS',
        'prenom' => 'Ibra',
        'nom' => 'Autre',
        'email' => 'ibra.habilitation@cofina.test',
        'statut' => 'actif',
        'departement' => 'FINANCES',
        'date_entree' => now()->subYear()->toDateString(),
    ]);

    $this->withoutVite()
        ->actingAs($user)
        ->get(route('habilitations.select-beneficiary'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('habilitations/SelectBeneficiary')
            ->has('subordonnes', 3)
            ->where('subordonnes', function ($subordonnes) use ($chef, $agent, $collegue) {
                $ids = collect($subordonnes)->pluck('id')->map(fn ($id) => (int) $id)->sort()->values();

                return $ids->all() === collect([$chef->id, $agent->id, $collegue->id])->sort()->values()->all();
            })
        );

    $this->withoutVite()
        ->actingAs($user)
        ->get(route('habilitations.create', ['beneficiary_id' => $collegue->id]))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('habilitations/Create'));
});
