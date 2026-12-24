<?php

use App\Models\Filiale;
use App\Models\Profil;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;

function utilisateurUi(array $slugs, ?Filiale $filiale = null): User
{
    test()->seed(RoleSeeder::class);

    $user = User::factory()->withoutTwoFactor()->create([
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $user->roles()->attach(Role::query()->whereIn('slug', $slugs)->pluck('id'));

    if ($filiale !== null) {
        $user->filiales()->attach($filiale->id);
    }

    return $user;
}

test('la liste des profils pagine 15 elements par defaut', function () {
    $filiale = Filiale::query()->create(['nom' => 'Filiale UI', 'actif' => true]);
    $admin = utilisateurUi(['admin'], $filiale);

    foreach (range(1, 16) as $i) {
        Profil::query()->create([
            'matricule' => 'UI'.$i,
            'prenom' => 'Prenom'.$i,
            'nom' => 'Nom'.$i,
            'email' => 'ui'.$i.'@cofina.test',
            'filiale_id' => $filiale->id,
        ]);
    }

    $this->withoutVite()
        ->actingAs($admin)
        ->get(route('profils.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('profils/Index')
            ->has('profils.data', 15)
            ->where('profils.per_page', 15)
        );
});

test('la page parametres du profil est accessible', function () {
    $user = utilisateurUi(['staff']);

    $this->withoutVite()
        ->actingAs($user)
        ->get(route('profile.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('settings/Profile'));
});
