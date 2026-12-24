<?php

use App\Models\Profil;
use App\Models\ProfilDocument;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

function utilisateurDocumentAvecRoles(array $slugs, array $attributs = []): User
{
    test()->seed(RoleSeeder::class);

    $user = User::factory()->withoutTwoFactor()->create(array_merge([
        'is_active' => true,
        'must_change_password' => false,
    ], $attributs));

    $roles = Role::query()->whereIn('slug', $slugs)->pluck('id');
    $user->roles()->attach($roles);

    return $user;
}

test('un collaborateur peut declarer un document administratif en attente', function () {
    Storage::fake('local');

    $user = utilisateurDocumentAvecRoles([], [
        'email' => 'staff.doc@cofina.test',
    ]);

    $profil = Profil::query()->create([
        'matricule' => 'DOC-STAFF-1',
        'prenom' => 'Awa',
        'nom' => 'Diop',
        'email' => 'staff.doc@cofina.test',
        'statut' => 'actif',
    ]);

    $this->actingAs($user)
        ->post(route('profils.documents-administratifs.store', $profil), [
            'type' => 'cni',
            'libelle' => 'CNI recto',
            'fichier' => UploadedFile::fake()->create('cni.pdf', 80, 'application/pdf'),
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $document = ProfilDocument::query()->where('profil_id', $profil->id)->first();

    expect($document)->not->toBeNull()
        ->and($document->type)->toBe('cni')
        ->and($document->statut)->toBe(ProfilDocument::STATUT_EN_ATTENTE)
        ->and($document->source)->toBe(ProfilDocument::SOURCE_STAFF)
        ->and($document->soumis_par)->toBe($user->id);

    Storage::disk('local')->assertExists($document->chemin);
});

test('un collaborateur ne peut pas declarer sur la fiche d un autre', function () {
    Storage::fake('local');

    $user = utilisateurDocumentAvecRoles([], [
        'email' => 'staff.a@cofina.test',
    ]);

    Profil::query()->create([
        'matricule' => 'DOC-A',
        'prenom' => 'Awa',
        'nom' => 'Diop',
        'email' => 'staff.a@cofina.test',
        'statut' => 'actif',
    ]);

    $autre = Profil::query()->create([
        'matricule' => 'DOC-B',
        'prenom' => 'Ibra',
        'nom' => 'Fall',
        'email' => 'staff.b@cofina.test',
        'statut' => 'actif',
    ]);

    $this->actingAs($user)
        ->post(route('profils.documents-administratifs.store', $autre), [
            'type' => 'rib',
            'fichier' => UploadedFile::fake()->create('rib.pdf', 40, 'application/pdf'),
        ])
        ->assertForbidden();
});

test('rh peut valider un document en attente', function () {
    Storage::fake('local');

    $rh = utilisateurDocumentAvecRoles(['responsable_rh']);
    $staff = User::factory()->withoutTwoFactor()->create([
        'email' => 'staff.val@cofina.test',
        'is_active' => true,
        'must_change_password' => false,
    ]);

    $profil = Profil::query()->create([
        'matricule' => 'DOC-VAL-1',
        'prenom' => 'Awa',
        'nom' => 'Sow',
        'email' => 'staff.val@cofina.test',
        'statut' => 'actif',
    ]);

    $document = $profil->documentsAnnexes()->create([
        'libelle' => 'Passeport',
        'type' => 'passeport',
        'nom' => 'passeport.pdf',
        'chemin' => 'profils/'.$profil->id.'/annexes/passeport.pdf',
        'statut' => ProfilDocument::STATUT_EN_ATTENTE,
        'source' => ProfilDocument::SOURCE_STAFF,
        'soumis_par' => $staff->id,
    ]);

    Storage::disk('local')->put($document->chemin, 'fake');

    $this->actingAs($rh)
        ->post(route('profils.documents.annexes.valider', [$profil, $document]))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $document->refresh();

    expect($document->statut)->toBe(ProfilDocument::STATUT_VALIDE)
        ->and($document->valide_par)->toBe($rh->id)
        ->and($document->valide_le)->not->toBeNull();
});

test('rh peut refuser un document en attente', function () {
    Storage::fake('local');

    $rh = utilisateurDocumentAvecRoles(['responsable_rh']);

    $profil = Profil::query()->create([
        'matricule' => 'DOC-REF-1',
        'prenom' => 'Fatou',
        'nom' => 'Ba',
        'statut' => 'actif',
    ]);

    $document = $profil->documentsAnnexes()->create([
        'libelle' => 'RIB',
        'type' => 'rib',
        'nom' => 'rib.pdf',
        'chemin' => 'profils/'.$profil->id.'/annexes/rib.pdf',
        'statut' => ProfilDocument::STATUT_EN_ATTENTE,
        'source' => ProfilDocument::SOURCE_STAFF,
    ]);

    $this->actingAs($rh)
        ->post(route('profils.documents.annexes.refuser', [$profil, $document]), [
            'motif_refus' => 'Document illisible',
        ])
        ->assertRedirect();

    $document->refresh();

    expect($document->statut)->toBe(ProfilDocument::STATUT_REFUSE)
        ->and($document->motif_refus)->toBe('Document illisible');
});

test('un admin n a pas acces a la file de validation documents', function () {
    $admin = utilisateurDocumentAvecRoles(['admin']);

    $this->actingAs($admin)
        ->get(route('profils.documents.a-valider'))
        ->assertForbidden();
});

test('la file rh liste les documents en attente', function () {
    $rh = utilisateurDocumentAvecRoles(['responsable_rh']);

    $profil = Profil::query()->create([
        'matricule' => 'DOC-LIST-1',
        'prenom' => 'Moussa',
        'nom' => 'Ndiaye',
        'statut' => 'actif',
    ]);

    $profil->documentsAnnexes()->create([
        'libelle' => 'CNI',
        'type' => 'cni',
        'nom' => 'cni.pdf',
        'chemin' => 'profils/x/cni.pdf',
        'statut' => ProfilDocument::STATUT_EN_ATTENTE,
        'source' => ProfilDocument::SOURCE_STAFF,
    ]);

    $profil->documentsAnnexes()->create([
        'libelle' => 'Ancien',
        'type' => 'autre',
        'nom' => 'ancien.pdf',
        'chemin' => 'profils/x/ancien.pdf',
        'statut' => ProfilDocument::STATUT_VALIDE,
        'source' => ProfilDocument::SOURCE_RH,
    ]);

    $this->actingAs($rh)
        ->get(route('profils.documents.a-valider'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('profils/DocumentsAValider')
            ->has('documents', 1)
            ->where('documents.0.type', 'cni')
        );
});

test('un depot rh reste en attente de validation drh', function () {
    Storage::fake('local');

    $filiale = \App\Models\Filiale::query()->create([
        'nom' => 'Filiale DOC RH',
        'code' => 'DOC-RH',
        'actif' => true,
    ]);

    $rh = utilisateurDocumentAvecRoles(['rh']);
    $rh->filiales()->attach($filiale->id);

    $profil = Profil::query()->create([
        'matricule' => 'DOC-RH-1',
        'prenom' => 'Khady',
        'nom' => 'Sarr',
        'statut' => 'actif',
        'filiale_id' => $filiale->id,
    ]);

    $this->actingAs($rh)
        ->post(route('profils.documents-administratifs.store', $profil), [
            'type' => 'diplome',
            'fichier' => UploadedFile::fake()->create('diplome.pdf', 50, 'application/pdf'),
        ])
        ->assertRedirect();

    $document = ProfilDocument::query()->where('profil_id', $profil->id)->first();

    expect($document->statut)->toBe(ProfilDocument::STATUT_EN_ATTENTE)
        ->and($document->source)->toBe(ProfilDocument::SOURCE_RH)
        ->and($document->valide_par)->toBeNull();
});

test('un depot drh est valide automatiquement', function () {
    Storage::fake('local');

    $drh = utilisateurDocumentAvecRoles(['responsable_rh']);

    $profil = Profil::query()->create([
        'matricule' => 'DOC-DRH-1',
        'prenom' => 'Khady',
        'nom' => 'Sarr',
        'statut' => 'actif',
    ]);

    $this->actingAs($drh)
        ->post(route('profils.documents-administratifs.store', $profil), [
            'type' => 'diplome',
            'fichier' => UploadedFile::fake()->create('diplome.pdf', 50, 'application/pdf'),
        ])
        ->assertRedirect();

    $document = ProfilDocument::query()->where('profil_id', $profil->id)->first();

    expect($document->statut)->toBe(ProfilDocument::STATUT_VALIDE)
        ->and($document->source)->toBe(ProfilDocument::SOURCE_RH)
        ->and($document->valide_par)->toBe($drh->id);
});

test('seul le drh peut valider un depot rh', function () {
    Storage::fake('local');

    $filiale = \App\Models\Filiale::query()->create([
        'nom' => 'Filiale DOC VAL',
        'code' => 'DOC-VAL',
        'actif' => true,
    ]);

    $rh = utilisateurDocumentAvecRoles(['rh']);
    $rh->filiales()->attach($filiale->id);

    $drh = utilisateurDocumentAvecRoles(['responsable_rh']);

    $profil = Profil::query()->create([
        'matricule' => 'DOC-VAL-RH',
        'prenom' => 'Ibra',
        'nom' => 'Fall',
        'statut' => 'actif',
        'filiale_id' => $filiale->id,
    ]);

    $document = $profil->documentsAnnexes()->create([
        'libelle' => 'Diplôme',
        'type' => 'diplome',
        'nom' => 'diplome.pdf',
        'chemin' => 'profils/'.$profil->id.'/annexes/diplome.pdf',
        'statut' => ProfilDocument::STATUT_EN_ATTENTE,
        'source' => ProfilDocument::SOURCE_RH,
        'soumis_par' => $rh->id,
    ]);

    Storage::disk('local')->put($document->chemin, 'fake');

    $this->actingAs($rh)
        ->post(route('profils.documents.annexes.valider', [$profil, $document]))
        ->assertForbidden();

    $this->actingAs($drh)
        ->post(route('profils.documents.annexes.valider', [$profil, $document]))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $document->refresh();

    expect($document->statut)->toBe(ProfilDocument::STATUT_VALIDE)
        ->and($document->valide_par)->toBe($drh->id);
});
