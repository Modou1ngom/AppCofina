<?php

use App\Models\Agence;
use App\Models\Filiale;
use App\Models\Profil;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;

function superAdminFiliale(): User
{
    test()->seed(RoleSeeder::class);

    $user = User::factory()->withoutTwoFactor()->create([
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $user->roles()->attach(Role::query()->where('slug', 'super_admin')->value('id'));

    return $user;
}

test('la liste des filiales compte les collaborateurs par filiale_id', function () {
    $superAdmin = superAdminFiliale();
    $filiale = Filiale::query()->create([
        'nom' => 'Sénégal Test',
        'actif' => true,
    ]);
    Profil::query()->create([
        'matricule' => 'T-FIL-1',
        'prenom' => 'Awa',
        'nom' => 'Ndiaye',
        'email' => 'awa.filiale@cofina.test',
        'site' => 'SIEGE',
        'filiale_id' => $filiale->id,
        'statut' => 'actif',
    ]);

    $this->withoutVite()
        ->actingAs($superAdmin)
        ->get(route('filiales.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('filiales/Index')
            ->where('filiales', fn ($filiales) => collect($filiales)->contains(
                fn ($item) => (int) $item['id'] === $filiale->id
                    && (int) $item['profils_count'] === 1
            ))
        );
});

test('la fiche filiale liste les collaborateurs rattaches par filiale_id', function () {
    $superAdmin = superAdminFiliale();
    $filiale = Filiale::query()->create([
        'nom' => 'Togo Test',
        'actif' => true,
    ]);
    $profil = Profil::query()->create([
        'matricule' => 'T-FIL-2',
        'prenom' => 'Koffi',
        'nom' => 'Mensah',
        'email' => 'koffi.filiale@cofina.test',
        'site' => 'Lome',
        'filiale_id' => $filiale->id,
        'statut' => 'actif',
    ]);

    $this->withoutVite()
        ->actingAs($superAdmin)
        ->get(route('filiales.show', $filiale))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('filiales/Show')
            ->where('filiale.profils_count', 1)
            ->has('profils.data', 1)
            ->where('profils.data.0.id', $profil->id)
            ->where('profils.data.0.matricule', 'T-FIL-2')
        );
});

test('une filiale rattachee ne peut pas etre supprimee', function () {
    $superAdmin = superAdminFiliale();
    $filiale = Filiale::query()->create([
        'nom' => 'Congo Test',
        'actif' => true,
    ]);
    Agence::query()->create([
        'nom' => 'Agence Congo Test',
        'code_agent' => 'CG-TEST',
        'filiale_id' => $filiale->id,
        'actif' => true,
    ]);

    $this->actingAs($superAdmin)
        ->delete(route('filiales.destroy', $filiale))
        ->assertRedirect(route('filiales.index'))
        ->assertSessionHas('error');

    expect(Filiale::query()->whereKey($filiale->id)->exists())->toBeTrue();
});

test('une filiale libre peut etre supprimee', function () {
    $superAdmin = superAdminFiliale();
    $filiale = Filiale::query()->create([
        'nom' => 'Filiale Libre Test',
        'actif' => true,
    ]);

    $this->actingAs($superAdmin)
        ->delete(route('filiales.destroy', $filiale))
        ->assertRedirect(route('filiales.index'))
        ->assertSessionHas('success');

    expect(Filiale::query()->whereKey($filiale->id)->exists())->toBeFalse();
});
