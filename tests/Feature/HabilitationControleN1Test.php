<?php

use App\Models\Filiale;
use App\Models\Habilitation;
use App\Models\Profil;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;

test('le controle voit et peut ouvrir la validation des demandes de ses n-1', function () {
    test()->seed(RoleSeeder::class);

    $filiale = Filiale::query()->create([
        'nom' => 'Filiale test contrôle',
        'actif' => true,
    ]);

    $controle = User::factory()->withoutTwoFactor()->create([
        'email' => 'controle.n1@cofina.test',
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $controle->roles()->attach(Role::query()->where('slug', 'controle')->value('id'));

    $profilControle = Profil::query()->create([
        'matricule' => Profil::generateMatricule(),
        'prenom' => 'Awa',
        'nom' => 'Controle',
        'email' => $controle->email,
        'statut' => 'actif',
        'filiale_id' => $filiale->id,
    ]);

    $nMoins1 = Profil::query()->create([
        'matricule' => Profil::generateMatricule(),
        'prenom' => 'Moussa',
        'nom' => 'Ndiaye',
        'email' => 'moussa.n1@cofina.test',
        'statut' => 'actif',
        'filiale_id' => $filiale->id,
        'n_plus_1_id' => $profilControle->id,
    ]);

    $demandeur = Profil::query()->create([
        'matricule' => Profil::generateMatricule(),
        'prenom' => 'Fatou',
        'nom' => 'Diop',
        'email' => 'fatou.demandeur@cofina.test',
        'statut' => 'actif',
        'filiale_id' => $filiale->id,
    ]);

    $autre = Profil::query()->create([
        'matricule' => Profil::generateMatricule(),
        'prenom' => 'Ibra',
        'nom' => 'Sarr',
        'email' => 'ibra.autre@cofina.test',
        'statut' => 'actif',
        'filiale_id' => $filiale->id,
    ]);

    $demande = Habilitation::query()->create([
        'requester_profile_id' => $demandeur->id,
        'beneficiary_profile_id' => $nMoins1->id,
        'request_type' => 'Creation',
        'status' => 'pending_n1',
    ]);

    Habilitation::query()->create([
        'requester_profile_id' => $autre->id,
        'beneficiary_profile_id' => $autre->id,
        'request_type' => 'Creation',
        'status' => 'pending_n1',
    ]);

    $this->actingAs($controle)
        ->get('/habilitations')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('habilitations/Index')
            ->has('habilitations.data', 1)
            ->where('habilitations.data.0.id', $demande->id)
        );

    $this->actingAs($controle)
        ->get(route('habilitations.etape3', $demande))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('habilitations/Etape3'));
});
