<?php

use App\Models\Filiale;
use App\Models\Habilitation;
use App\Models\Profil;
use App\Models\ProfilRemuneration;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;

function utilisateurSecurite(array $slugs, ?Filiale $filiale = null): User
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

function filialeSecurite(string $nom): Filiale
{
    return Filiale::query()->create([
        'nom' => $nom,
        'actif' => true,
    ]);
}

function profilSecurite(Filiale $filiale, string $matricule, array $overrides = []): Profil
{
    return Profil::query()->create(array_merge([
        'matricule' => $matricule,
        'prenom' => 'Awa',
        'nom' => 'Ndiaye',
        'email' => strtolower($matricule).'@cofina.test',
        'statut' => 'actif',
        'filiale_id' => $filiale->id,
        'telephone' => '770000000',
        'numero_cni' => 'CNI-SECRET',
        'numero_compte' => 'CPT-SECRET',
    ], $overrides));
}

test('un admin de filiale ne contourne plus les routes reservees a d autres roles', function () {
    $filiale = filialeSecurite('Filiale admin roles');
    $admin = utilisateurSecurite(['admin'], $filiale);

    $this->actingAs($admin)->get(route('filiales.index'))->assertForbidden();
    $this->actingAs($admin)->get(route('departements.create'))->assertForbidden();
    $this->actingAs($admin)->get(route('users.index'))->assertOk();
});

test('les props partagees n exposent plus le compte ni le dossier complets', function () {
    $filiale = filialeSecurite('Filiale props');
    $user = utilisateurSecurite(['metier'], $filiale);
    profilSecurite($filiale, 'MSEC01', ['email' => $user->email]);

    $this->withoutVite()
        ->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('auth.user.id')
            ->has('auth.user.name')
            ->has('auth.user.email')
            ->missing('auth.user.password')
            ->missing('auth.user.two_factor_secret')
            ->missing('auth.user.remember_token')
            ->missing('auth.user.pin_hash')
            ->missing('auth.profil.numero_cni')
            ->missing('auth.profil.telephone')
            ->missing('auth.profil.numero_compte')
            ->missing('auth.profil.signature')
        );
});

test('la liste et la fiche collaborateur n envoient plus le dossier brut', function () {
    $filiale = filialeSecurite('Filiale payload');
    $rh = utilisateurSecurite(['rh'], $filiale);
    $profil = profilSecurite($filiale, 'MSEC02');

    $this->withoutVite()
        ->actingAs($rh)
        ->get(route('profils.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('profils.data.0.id')
            ->missing('profils.data.0.numero_cni')
            ->missing('profils.data.0.numero_compte')
            ->missing('profils.data.0.telephone')
            ->missing('profils.data.0.adresse')
        );

    $this->withoutVite()
        ->actingAs($rh)
        ->get(route('profils.show', $profil))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('profil.matricule', 'MSEC02')
            ->missing('profil.numero_compte')
            ->missing('profil.numero_cni')
            ->missing('profil.signature')
            ->missing('profil.piece_identite_chemin')
            ->missing('profil.cv_chemin')
        );
});

test('un collaborateur ne peut pas ouvrir ni modifier l habilitation d un autre', function () {
    $filiale = filialeSecurite('Filiale habilitation');
    $demandeurUser = utilisateurSecurite(['metier'], $filiale);
    $intrus = utilisateurSecurite(['metier'], $filiale);
    $demandeur = profilSecurite($filiale, 'MSEC03', ['email' => $demandeurUser->email, 'prenom' => 'Fatou']);
    $beneficiaire = profilSecurite($filiale, 'MSEC04', ['prenom' => 'Moussa', 'email' => 'moussa.sec@cofina.test']);
    profilSecurite($filiale, 'MSEC05', ['email' => $intrus->email, 'prenom' => 'Ibra']);

    $demande = Habilitation::query()->create([
        'requester_profile_id' => $demandeur->id,
        'beneficiary_profile_id' => $beneficiaire->id,
        'request_type' => 'Creation',
        'status' => 'draft',
    ]);

    $this->actingAs($demandeurUser)->get(route('habilitations.show', $demande))->assertOk();
    $this->actingAs($intrus)->get(route('habilitations.show', $demande))->assertForbidden();
    $this->actingAs($intrus)->get(route('habilitations.etape2', $demande))->assertForbidden();
    $this->actingAs($intrus)->put(route('habilitations.update-etape2', $demande), [
        'requested_profile' => 'Profil Specifique',
        'profile_type' => 'Consultation simple',
        'applications' => ['Flexcube'],
    ])->assertForbidden();
});

test('un admin ne peut pas attribuer le role super admin', function () {
    $filiale = filialeSecurite('Filiale roles');
    $admin = utilisateurSecurite(['admin'], $filiale);
    $profil = profilSecurite($filiale, 'MSEC06');
    $superAdminRoleId = Role::query()->where('slug', 'super_admin')->value('id');
    $metierRoleId = Role::query()->where('slug', 'metier')->value('id');

    $this->actingAs($admin)->post(route('users.store'), [
        'name' => 'Compte test',
        'email' => 'compte.sec@cofina.test',
        'password' => 'Password1!',
        'password_confirmation' => 'Password1!',
        'profil_id' => $profil->id,
        'roles' => [$superAdminRoleId],
        'filiales' => [$filiale->id],
    ])->assertForbidden();

    $this->actingAs($admin)->post(route('users.store'), [
        'name' => 'Compte metier',
        'email' => 'compte.metier.sec@cofina.test',
        'password' => 'Password1!',
        'password_confirmation' => 'Password1!',
        'profil_id' => $profil->id,
        'roles' => [$metierRoleId],
        'filiales' => [$filiale->id],
    ])->assertRedirect();
});

test('le pointage et l import des salaires restent dans la filiale', function () {
    $filialeA = filialeSecurite('Filiale A secu');
    $filialeB = filialeSecurite('Filiale B secu');
    $it = utilisateurSecurite(['admin', 'it'], $filialeA);
    $rh = utilisateurSecurite(['responsable_rh'], $filialeA);

    $profilA = profilSecurite($filialeA, 'MSEC07', [
        'pointage_statut' => Profil::POINTAGE_EN_ATTENTE,
    ]);
    $profilB = profilSecurite($filialeB, 'MSEC08', [
        'prenom' => 'Hors',
        'pointage_statut' => Profil::POINTAGE_EN_ATTENTE,
        'email' => 'hors.sec@cofina.test',
    ]);

    $this->withoutVite()
        ->actingAs($it)
        ->get(route('profils.pointage'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('profils', 1)
            ->where('profils.0.id', $profilA->id)
        );

    $this->actingAs($it)
        ->post(route('profils.pointage.confirmer', $profilB))
        ->assertForbidden();

    $this->actingAs($rh);
    $import = new \App\Support\RemunerationExcelImport;
    $chemin = sys_get_temp_dir().'/salaires-secu-'.uniqid().'.csv';
    file_put_contents($chemin, "Matricule;Salaire brut;Date effet\nMSEC08;500000;2026-01-01\n");

    $resultat = $import->importer($chemin, $rh, 'salaires.csv');

    expect(ProfilRemuneration::query()->where('profil_id', $profilB->id)->exists())->toBeFalse()
        ->and($resultat['importes'] + $resultat['mis_a_jour'])->toBe(0);
});
