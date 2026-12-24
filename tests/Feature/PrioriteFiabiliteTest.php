<?php

use App\Models\Filiale;
use App\Models\Habilitation;
use App\Models\Profil;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;

test('le seeder principal cree les comptes it et audit', function () {
    $this->seed(DatabaseSeeder::class);

    $it = User::query()->where('email', 'it@example.com')->first();
    $audit = User::query()->where('email', 'audit@example.com')->first();

    expect($it)->not->toBeNull()
        ->and($it->hasRole('it'))->toBeTrue()
        ->and($audit)->not->toBeNull()
        ->and($audit->hasRole('audit'))->toBeTrue();
});

test('la page edition d une habilitation redirige vers le workflow', function () {
    test()->seed(RoleSeeder::class);

    $filiale = Filiale::query()->create(['nom' => 'Filiale edit', 'actif' => true]);
    $user = User::factory()->withoutTwoFactor()->create([
        'is_active' => true,
        'must_change_password' => false,
        'email' => 'demandeur.edit@cofina.test',
    ]);
    $user->roles()->attach(Role::query()->where('slug', 'metier')->value('id'));
    $user->filiales()->attach($filiale->id);

    $demandeur = Profil::query()->create([
        'matricule' => 'MEDIT1',
        'prenom' => 'Awa',
        'nom' => 'Ndiaye',
        'email' => $user->email,
        'statut' => 'actif',
        'filiale_id' => $filiale->id,
    ]);
    $beneficiaire = Profil::query()->create([
        'matricule' => 'MEDIT2',
        'prenom' => 'Moussa',
        'nom' => 'Fall',
        'email' => 'benef.edit@cofina.test',
        'statut' => 'actif',
        'filiale_id' => $filiale->id,
    ]);

    $brouillon = Habilitation::query()->create([
        'requester_profile_id' => $demandeur->id,
        'beneficiary_profile_id' => $beneficiaire->id,
        'request_type' => 'Creation',
        'status' => 'draft',
    ]);
    $enCours = Habilitation::query()->create([
        'requester_profile_id' => $demandeur->id,
        'beneficiary_profile_id' => $beneficiaire->id,
        'request_type' => 'Creation',
        'status' => 'pending_n1',
    ]);

    $this->actingAs($user)
        ->get(route('habilitations.edit', $brouillon))
        ->assertRedirect(route('habilitations.etape2', $brouillon));

    $this->actingAs($user)
        ->get(route('habilitations.edit', $enCours))
        ->assertRedirect(route('habilitations.show', $enCours));
});

test('une page inexistante affiche l ecran d erreur applicatif', function () {
    $this->withoutVite()
        ->get('/page-inexistante-cofirh')
        ->assertNotFound()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Error')
            ->where('status', 404)
        );
});

test('un acces refuse affiche l ecran d erreur applicatif', function () {
    test()->seed(RoleSeeder::class);

    $user = User::factory()->withoutTwoFactor()->create([
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $user->roles()->attach(Role::query()->where('slug', 'metier')->value('id'));

    $this->withoutVite()
        ->actingAs($user)
        ->get(route('filiales.index'))
        ->assertForbidden()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Error')
            ->where('status', 403)
        );
});

test('les messages de validation sont en francais', function () {
    $this->from(route('login'))
        ->post(route('login.store'), [])
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors(['email', 'password']);

    $messages = session('errors')->getBag('default');

    expect($messages->first('email'))->toContain('obligatoire')
        ->and(app()->getLocale())->toBe('fr');
});

test('un compte audit peut ouvrir le journal d audit', function () {
    test()->seed(RoleSeeder::class);

    $user = User::factory()->withoutTwoFactor()->create([
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $user->roles()->attach(Role::query()->where('slug', 'audit')->value('id'));

    $this->withoutVite()
        ->actingAs($user)
        ->get(route('security.audit-logs'))
        ->assertOk();
});
