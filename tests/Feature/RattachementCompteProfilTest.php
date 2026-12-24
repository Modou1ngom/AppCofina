<?php

use App\Models\Profil;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;

function superAdminPourRattachement(): User
{
    test()->seed(RoleSeeder::class);

    $user = User::factory()->withoutTwoFactor()->create([
        'name' => 'Super Admin Test',
        'email' => 'superadmin.rattachement@cofina.test',
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $user->roles()->attach(Role::query()->where('slug', 'super_admin')->value('id'));

    return $user;
}

test('le superadmin voit un compte existant meme sans profil rattache', function () {
    $superAdmin = superAdminPourRattachement();
    $compte = User::factory()->withoutTwoFactor()->create([
        'name' => 'Awa Sans Profil',
        'email' => 'awa.sans.profil@cofina.test',
        'is_active' => true,
        'must_change_password' => false,
    ]);

    $this->withoutVite()
        ->actingAs($superAdmin)
        ->get(route('users.index', ['search' => 'awa.sans.profil@cofina.test']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('users/Index')
            ->has('users.data', 1)
            ->where('users.data.0.id', $compte->id)
            ->where('users.data.0.email', 'awa.sans.profil@cofina.test')
        );
});

test('le superadmin peut filtrer les comptes sans profil', function () {
    $superAdmin = superAdminPourRattachement();
    User::factory()->withoutTwoFactor()->create([
        'name' => 'Compte Libre Filtre',
        'email' => 'compte.libre.filtre@cofina.test',
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $profil = Profil::query()->create([
        'matricule' => Profil::generateMatricule(),
        'prenom' => 'Lie',
        'nom' => 'Profil',
        'email' => 'lie.profil.filtre@cofina.test',
        'statut' => 'actif',
    ]);
    User::factory()->withoutTwoFactor()->create([
        'name' => 'Compte Lie Filtre',
        'email' => $profil->email,
        'is_active' => true,
        'must_change_password' => false,
    ]);

    $this->withoutVite()
        ->actingAs($superAdmin)
        ->get(route('users.index', ['rattachement' => 'sans_profil', 'search' => 'filtre@cofina.test']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('users/Index')
            ->has('users.data', 1)
            ->where('users.data.0.email', 'compte.libre.filtre@cofina.test')
        );
});

test('la creation de profil propose les comptes existants non rattaches', function () {
    $superAdmin = superAdminPourRattachement();
    $compte = User::factory()->withoutTwoFactor()->create([
        'name' => 'Moussa Compte Libre',
        'email' => 'moussa.compte.libre@cofina.test',
        'is_active' => true,
        'must_change_password' => false,
    ]);

    $this->withoutVite()
        ->actingAs($superAdmin)
        ->get(route('profils.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('profils/Create')
            ->has('utilisateursDisponibles')
            ->where('utilisateursDisponibles', fn ($users) => collect($users)->contains(
                fn ($user) => (int) $user['id'] === $compte->id
                    && $user['email'] === 'moussa.compte.libre@cofina.test'
            ))
        );
});

test('un profil peut etre cree avec l e-mail d un compte utilisateur deja existant', function () {
    $superAdmin = superAdminPourRattachement();
    $compte = User::factory()->withoutTwoFactor()->create([
        'name' => 'Fatou Compte Existant',
        'email' => 'fatou.compte.existant@cofina.test',
        'is_active' => true,
        'must_change_password' => false,
    ]);

    $this->actingAs($superAdmin)
        ->post('/profils', [
            'nom' => 'Compte',
            'prenom' => 'Fatou',
            'email' => 'fatou.compte.existant@cofina.test',
            'statut' => 'actif',
            'date_entree' => '2026-12-01',
        ])
        ->assertRedirect(route('profils.index'));

    $profil = Profil::query()->where('email', 'fatou.compte.existant@cofina.test')->first();

    expect($profil)->not->toBeNull()
        ->and(User::query()->where('email', 'fatou.compte.existant@cofina.test')->count())->toBe(1)
        ->and($compte->fresh()->profil?->id)->toBe($profil->id);
});

test('la modification de profil propose le compte deja lie et les comptes libres', function () {
    $superAdmin = superAdminPourRattachement();
    $profil = Profil::query()->create([
        'matricule' => Profil::generateMatricule(),
        'prenom' => 'Ibra',
        'nom' => 'Fall',
        'email' => null,
        'statut' => 'actif',
    ]);
    $compteLibre = User::factory()->withoutTwoFactor()->create([
        'name' => 'Ibra Compte Libre',
        'email' => 'ibra.compte.libre@cofina.test',
        'is_active' => true,
        'must_change_password' => false,
    ]);

    $this->withoutVite()
        ->actingAs($superAdmin)
        ->get(route('profils.edit', $profil))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('profils/Edit')
            ->has('utilisateursDisponibles')
            ->where('utilisateursDisponibles', fn ($users) => collect($users)->contains(
                fn ($user) => (int) $user['id'] === $compteLibre->id
            ))
        );
});
