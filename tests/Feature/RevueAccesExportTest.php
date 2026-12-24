<?php

use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;

function utilisateurRevueAcces(array $slugs): User
{
    test()->seed(RoleSeeder::class);

    $user = User::factory()->withoutTwoFactor()->create([
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $user->roles()->attach(Role::query()->whereIn('slug', $slugs)->pluck('id'));

    return $user;
}

test('un responsable rh ne peut pas exporter la revue des acces', function () {
    $user = utilisateurRevueAcces(['responsable_rh']);

    $this->actingAs($user)
        ->get(route('profils.revue-acces.export'))
        ->assertForbidden();
});

test('un gestionnaire rh ne peut pas exporter la revue des acces', function () {
    $user = utilisateurRevueAcces(['rh']);

    $this->actingAs($user)
        ->get(route('profils.revue-acces.export'))
        ->assertForbidden();
});

test('un profil it peut exporter la revue des acces', function () {
    $user = utilisateurRevueAcces(['it']);

    $this->actingAs($user)
        ->get(route('profils.revue-acces.export'))
        ->assertOk()
        ->assertDownload();
});
