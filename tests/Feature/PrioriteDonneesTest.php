<?php

use App\Models\Agence;
use App\Models\Departement;
use App\Models\Profil;
use App\Models\User;
use App\Services\MissionAccessService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

test('une fiche au libelle connu recoit les cles du referentiel sans changer le texte', function () {
    $departement = Departement::query()->create(['nom' => 'IT', 'actif' => true]);
    $agence = Agence::query()->create(['nom' => 'Siege P4', 'actif' => true]);

    $profil = Profil::query()->create([
        'matricule' => 'P4ORG1',
        'prenom' => 'Awa',
        'nom' => 'Ndiaye',
        'departement' => 'IT',
        'site' => 'Siege P4',
        'statut' => 'actif',
    ]);

    expect($profil->fresh()->departement_id)->toBe($departement->id)
        ->and($profil->fresh()->agence_id)->toBe($agence->id)
        ->and($profil->fresh()->getRawOriginal('departement'))->toBe('IT')
        ->and($profil->fresh()->site)->toBe('Siege P4')
        ->and($departement->profils()->whereKey($profil->id)->exists())->toBeTrue()
        ->and($agence->profils()->whereKey($profil->id)->exists())->toBeTrue();
});

test('un libelle hors referentiel reste en texte sans cle inventee', function () {
    Departement::query()->create(['nom' => 'FINANCES', 'actif' => true]);

    $profil = Profil::query()->create([
        'matricule' => 'P4ORG2',
        'prenom' => 'Moussa',
        'nom' => 'Fall',
        'departement' => 'Finance',
        'site' => 'Agence inconnue',
        'statut' => 'actif',
    ]);

    expect($profil->fresh()->departement_id)->toBeNull()
        ->and($profil->fresh()->agence_id)->toBeNull()
        ->and($profil->fresh()->getRawOriginal('departement'))->toBe('Finance')
        ->and($profil->fresh()->site)->toBe('Agence inconnue');
});

test('le n plus 1 de la fiche devient le manager du compte', function () {
    $n1 = Profil::query()->create([
        'matricule' => 'P4N1',
        'prenom' => 'Chef',
        'nom' => 'Ndiaye',
        'email' => 'chef.p4@cofina.test',
        'statut' => 'actif',
    ]);
    $userN1 = User::factory()->withoutTwoFactor()->create([
        'email' => $n1->email,
        'is_active' => true,
        'must_change_password' => false,
    ]);

    $collaborateur = Profil::query()->create([
        'matricule' => 'P4COL',
        'prenom' => 'Agent',
        'nom' => 'Fall',
        'email' => 'agent.p4@cofina.test',
        'n_plus_1_id' => $n1->id,
        'statut' => 'actif',
    ]);
    $user = User::factory()->withoutTwoFactor()->create([
        'email' => $collaborateur->email,
        'is_active' => true,
        'must_change_password' => false,
    ]);

    app(\App\Services\ProfilUserProvisioningService::class)->syncUserFromProfil($user, $collaborateur);

    expect($user->fresh()->manager_id)->toBe($userN1->id)
        ->and(app(MissionAccessService::class)->resoudreN1ValidateurId($user->fresh()))->toBe($userN1->id);
});

test('les colonnes pii chiffrees acceptent le ciphertext', function () {
    $profil = Profil::query()->create([
        'matricule' => 'P4PII',
        'prenom' => 'Awa',
        'nom' => 'Diop',
        'telephone' => '770001122',
        'numero_cni' => '1234567890123',
        'statut' => 'actif',
    ]);

    $brut = DB::table('profiles')->where('id', $profil->id)->first();

    expect(strlen((string) $brut->telephone))->toBeGreaterThan(64)
        ->and(strlen((string) $brut->numero_cni))->toBeGreaterThan(64)
        ->and(Schema::hasIndex('profiles', 'profiles_statut_index'))->toBeTrue()
        ->and(Schema::hasIndex('habilitations', 'habilitations_status_index'))->toBeTrue()
        ->and(Schema::hasIndex('missions', 'missions_current_step_index'))->toBeTrue();
});
