<?php

use App\Models\Filiale;
use App\Models\Profil;
use App\Models\ProfilEvaluation;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

function utilisateurResponsableRhPerformance(): User
{
    test()->seed(RoleSeeder::class);

    $user = User::factory()->withoutTwoFactor()->create([
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $user->roles()->attach(Role::query()->where('slug', 'responsable_rh')->value('id'));

    return $user;
}

function utilisateurEquipeRhPerformance(): User
{
    test()->seed(RoleSeeder::class);

    $user = User::factory()->withoutTwoFactor()->create([
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $user->roles()->attach(Role::query()->where('slug', 'rh')->value('id'));

    return $user;
}

function fichierPerformance(array $lignes): string
{
    $classeur = new Spreadsheet();
    $feuille = $classeur->getActiveSheet();
    $feuille->fromArray($lignes);
    $chemin = tempnam(sys_get_temp_dir(), 'perf').'.xlsx';
    (new Xlsx($classeur))->save($chemin);

    return $chemin;
}

test('le responsable rh importe la table de performance et met a jour une campagne existante', function () {
    $rh = utilisateurResponsableRhPerformance();
    $profil = Profil::query()->create([
        'matricule' => 'T-PERF-1',
        'prenom' => 'Awa',
        'nom' => 'Diop',
        'email' => 'awa.diop@cofina.test',
        'fonction' => 'Analyste',
        'statut' => 'actif',
        'date_entree' => '2020-01-01',
    ]);

    $chemin = fichierPerformance([
        ['Prenom', 'Nom', 'Email', 'Statut Evaluation', 'Note finale', 'Positionnement'],
        ['Awa', 'Diop', 'awa.diop@cofina.test', 'Validée', '16', 'Talent'],
        ['Inconnu', 'Personne', 'inconnu@cofina.test', 'Validée', '10', 'Junior'],
    ]);

    $this->actingAs($rh)
        ->post(route('profils.performances.import.store'), [
            'file' => new UploadedFile($chemin, 'performance.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true),
            'annee' => 2026,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $evaluation = ProfilEvaluation::query()->where('profil_id', $profil->id)->first();
    expect($evaluation)->not->toBeNull()
        ->and($evaluation->annee)->toBe(2026)
        ->and($evaluation->statut_evaluation)->toBe('Validée')
        ->and($evaluation->note_finale)->toBe('16')
        ->and($evaluation->positionnement)->toBe('Talent');

    $chemin = fichierPerformance([
        ['Prenom', 'Nom', 'Email', 'Statut Evaluation', 'Note finale', 'Positionnement'],
        ['Awa', 'Diop', 'awa.diop@cofina.test', 'Clôturée', '18', 'Expert'],
    ]);

    $this->actingAs($rh)
        ->post(route('profils.performances.import.store'), [
            'file' => new UploadedFile($chemin, 'performance.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true),
            'annee' => 2026,
        ])
        ->assertRedirect();

    expect(ProfilEvaluation::query()->where('profil_id', $profil->id)->count())->toBe(1)
        ->and($profil->evaluations()->first()->note_finale)->toBe('18');
});

test('le modele de performance se telecharge en excel', function () {
    $rh = utilisateurResponsableRhPerformance();

    $this->actingAs($rh)
        ->get(route('profils.performances.modele'))
        ->assertOk()
        ->assertDownload('modele_performance.xlsx');
});

test('un collaborateur sans role rh ne peut pas importer la performance', function () {
    test()->seed(RoleSeeder::class);
    $user = User::factory()->withoutTwoFactor()->create([
        'is_active' => true,
        'must_change_password' => false,
    ]);

    $this->actingAs($user)
        ->get(route('profils.performances.import'))
        ->assertForbidden();
});

test('un membre de lequipe rh ne peut pas importer la performance', function () {
    $rh = utilisateurEquipeRhPerformance();

    $this->actingAs($rh)
        ->get(route('profils.performances.import'))
        ->assertForbidden();

    $this->actingAs($rh)
        ->get(route('profils.performances.modele'))
        ->assertForbidden();
});

test('un rh delegue peut importer la performance', function () {
    test()->seed(RoleSeeder::class);

    $delegue = User::factory()->withoutTwoFactor()->create([
        'is_active' => true,
        'must_change_password' => false,
    ]);
    $delegue->roles()->attach(
        Role::query()->whereIn('slug', ['rh', 'rh_performance'])->pluck('id')
    );

    $filiale = Filiale::query()->create([
        'nom' => 'Cofina Performance Delegation',
        'actif' => true,
    ]);
    $delegue->filiales()->attach($filiale->id);

    $profil = Profil::query()->create([
        'matricule' => 'T-PERF-2',
        'prenom' => 'Awa',
        'nom' => 'Diop',
        'email' => 'awa.diop.delegue@cofina.test',
        'fonction' => 'Analyste',
        'statut' => 'actif',
        'date_entree' => '2020-01-01',
        'filiale_id' => $filiale->id,
    ]);

    $chemin = fichierPerformance([
        ['Prenom', 'Nom', 'Email', 'Statut Evaluation', 'Note finale', 'Positionnement'],
        ['Awa', 'Diop', 'awa.diop.delegue@cofina.test', 'Validée', '15', 'Confirmé'],
    ]);

    $this->actingAs($delegue)
        ->post(route('profils.performances.import.store'), [
            'file' => new UploadedFile($chemin, 'performance.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true),
            'annee' => 2026,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect(ProfilEvaluation::query()->where('profil_id', $profil->id)->exists())->toBeTrue();
});
