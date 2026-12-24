<?php

use App\Models\Filiale;
use App\Models\Profil;
use App\Models\ProfilEvaluation;
use App\Models\ProfilRemuneration;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RoleSeeder;
use Inertia\Testing\AssertableInertia as Assert;

function utilisateurAvecRoles(array $slugs): User
{
    test()->seed(RoleSeeder::class);

    $user = User::factory()->withoutTwoFactor()->create([
        'is_active' => true,
        'must_change_password' => false,
    ]);

    $roles = Role::query()->whereIn('slug', $slugs)->pluck('id');
    $user->roles()->attach($roles);

    return $user;
}

test('un gestionnaire rh ne voit que le dossier et le parcours', function () {
    $user = utilisateurAvecRoles(['rh']);

    $this->actingAs($user)
        ->get('/profils/create')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('profils/Create')
            ->has('etapes', 2)
            ->where('etapes.0.key', 'vue_ensemble')
            ->where('etapes.1.key', 'parcours')
        );
});

test('un administrateur voit la remuneration mais pas l evaluation a la creation', function () {
    $user = utilisateurAvecRoles(['super_admin']);

    $this->actingAs($user)
        ->get('/profils/create')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('profils/Create')
            ->has('etapes', 3)
            ->where('etapes.0.key', 'vue_ensemble')
            ->where('etapes.1.key', 'parcours')
            ->where('etapes.2.key', 'remuneration')
            ->missing('etapes.3')
        );
});

test('un responsable rh sans role gestionnaire accede au dossier staff', function () {
    $user = utilisateurAvecRoles(['responsable_rh']);

    $this->actingAs($user)
        ->get('/profils')
        ->assertOk();

    $this->actingAs($user)
        ->get('/profils/create')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('etapes', 3)
            ->where('etapes.2.key', 'remuneration')
        );
});

test('le responsable rh ouvre les etapes sensibles', function () {
    $user = utilisateurAvecRoles(['rh', 'responsable_rh']);

    $this->actingAs($user)
        ->get('/profils/create')
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('etapes', 3)
            ->where('etapes.2.key', 'remuneration')
        );
});

test('la creation par un profil habilite enregistre le salaire sans evaluation', function () {
    $user = utilisateurAvecRoles(['super_admin']);

    $this->actingAs($user)
        ->post('/profils', [
            'nom' => 'Ndiaye',
            'prenom' => 'Awa',
            'email' => 'awa.ndiaye.etapes@cofina.test',
            'departement' => 'RH',
            'date_embauche' => '2026-11-01',
            'date_entree' => '2026-11-01',
            'motif_arrivee' => 'Recrutement',
            'statut' => 'actif',
            'remuneration_date_effet' => '2026-11-01',
            'remuneration_nouveau_brut' => 350000,
            'remuneration_nouveau_net' => 280000,
            'remuneration_motif' => 'embauche',
            'evaluation_annee' => 2026,
            'evaluation_position_9box_actuelle' => '5 — Professionnel',
            'evaluation_risque_depart' => 'faible',
            'evaluation_readiness' => 'Prêt dans 1 an',
        ])
        ->assertRedirect(route('profils.index'));

    $profil = Profil::query()->where('email', 'awa.ndiaye.etapes@cofina.test')->first();

    expect($profil)->not->toBeNull();

    $this->assertDatabaseHas('profil_mouvements', [
        'profil_id' => $profil->id,
        'motif' => 'Recrutement',
    ]);

    $this->assertDatabaseHas('profil_remunerations', [
        'profil_id' => $profil->id,
        'motif' => ProfilRemuneration::MOTIF_EMBAUCHE,
        'nouveau_brut' => 350000,
        'nouveau_net' => 280000,
    ]);

    $this->assertDatabaseMissing('profil_evaluations', [
        'profil_id' => $profil->id,
    ]);
});

test('un gestionnaire rh ne peut pas enregistrer de salaire', function () {
    $user = utilisateurAvecRoles(['rh']);
    $filiale = Filiale::query()->create([
        'nom' => 'Cofina Test',
        'actif' => true,
    ]);
    $user->filiales()->attach($filiale->id);

    $this->actingAs($user)
        ->post('/profils', [
            'nom' => 'Ba',
            'prenom' => 'Moussa',
            'email' => 'moussa.ba.etapes@cofina.test',
            'date_entree' => '2026-11-02',
            'statut' => 'actif',
            'remuneration_date_effet' => '2026-11-02',
            'remuneration_nouveau_brut' => 900000,
            'remuneration_nouveau_net' => 700000,
            'evaluation_position_9box_actuelle' => '9 — Top talent',
        ])
        ->assertRedirect(route('profils.index'));

    $profil = Profil::query()->where('email', 'moussa.ba.etapes@cofina.test')->first();

    expect($profil)->not->toBeNull()
        ->and(ProfilRemuneration::query()->where('profil_id', $profil->id)->count())->toBe(0)
        ->and(ProfilEvaluation::query()->where('profil_id', $profil->id)->count())->toBe(0);
});

test('la creation enregistre les rubriques du cahier des charges', function () {
    $user = utilisateurAvecRoles(['super_admin']);

    $this->actingAs($user)
        ->post('/profils', [
            'nom' => 'Faye',
            'prenom' => 'Bineta',
            'email' => 'bineta.faye.cdc@cofina.test',
            'date_entree' => '2026-11-01',
            'statut_professionnel' => 'suspendu',
            'lieu_naissance' => 'Dakar',
            'direction' => 'Support',
            'code_poste' => 'IT-01',
            'famille_metier' => 'Systèmes',
            'pays' => 'Sénégal',
            'ville' => 'Dakar',
            'mode_travail' => 'hybride',
            'email_personnel' => 'bineta.faye@example.com',
            'ayants_droit' => [
                ['nom' => 'Awa Faye', 'lien' => 'Enfant', 'date_naissance' => '2018-04-01'],
            ],
            'type_contrat' => 'CDI',
        ])
        ->assertRedirect(route('profils.index'));

    $profil = Profil::query()->where('email', 'bineta.faye.cdc@cofina.test')->first();

    expect($profil)->not->toBeNull()
        ->and($profil->lieu_naissance)->toBe('Dakar')
        ->and($profil->direction)->toBe('Support')
        ->and($profil->code_poste)->toBe('IT-01')
        ->and($profil->mode_travail)->toBe('hybride')
        ->and($profil->statut)->toBe('actif')
        ->and($profil->statut_professionnel)->toBe('suspendu')
        ->and($profil->ayants_droit[0]['nom'])->toBe('Awa Faye');
});

test('un cdd sans date de fin est refuse', function () {
    $user = utilisateurAvecRoles(['super_admin']);

    $this->actingAs($user)
        ->from('/profils/create')
        ->post('/profils', [
            'nom' => 'Gueye',
            'prenom' => 'Ibrahima',
            'email' => 'ibrahima.gueye.cdc@cofina.test',
            'type_contrat' => 'CDD',
            'statut' => 'actif',
        ])
        ->assertRedirect('/profils/create')
        ->assertSessionHasErrors('date_fin_contrat');
});

test('la fiche masque la remuneration au gestionnaire rh', function () {
    $rh = utilisateurAvecRoles(['rh']);
    $filiale = Filiale::query()->create([
        'nom' => 'Cofina Lecture',
        'actif' => true,
    ]);
    $rh->filiales()->attach($filiale->id);

    $profil = Profil::query()->create([
        'matricule' => Profil::generateMatricule(),
        'prenom' => 'Fatou',
        'nom' => 'Sarr',
        'email' => 'fatou.sarr.etapes@cofina.test',
        'statut' => 'actif',
        'filiale_id' => $filiale->id,
        'date_entree' => '2026-01-01',
    ]);

    ProfilRemuneration::query()->create([
        'profil_id' => $profil->id,
        'date_effet' => '2026-01-01',
        'nouveau_brut' => 450000,
        'nouveau_net' => 360000,
        'motif' => 'embauche',
    ]);

    $this->actingAs($rh)
        ->get("/profils/{$profil->id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('profils/Show')
            ->has('etapes', 2)
            ->where('profil.remunerations', [])
            ->where('profil.evaluations', [])
            ->missing('profil.remunerations.0')
        );

    $admin = utilisateurAvecRoles(['super_admin']);

    $this->actingAs($admin)
        ->get("/profils/{$profil->id}")
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('etapes', 4)
            ->has('profil.remunerations', 1)
            ->where('profil.remunerations.0.nouveau_brut', '450000.00')
        );
});

test('un celibataire n enregistre ni enfants ni ayants droit', function () {
    $user = utilisateurAvecRoles(['super_admin']);

    $this->actingAs($user)
        ->post('/profils', [
            'nom' => 'Diallo',
            'prenom' => 'Moussa',
            'situation_matrimoniale' => 'Célibataire',
            'nombre_enfants' => 2,
            'ayants_droit' => [
                ['nom' => 'Awa Diallo', 'lien' => 'Enfant', 'date_naissance' => '2018-04-01'],
            ],
            'statut' => 'actif',
        ])
        ->assertRedirect();

    $profil = Profil::query()->where('prenom', 'Moussa')->where('nom', 'Diallo')->first();

    expect($profil)->not->toBeNull()
        ->and($profil->situation_matrimoniale)->toBe('Célibataire')
        ->and($profil->nombre_enfants)->toBeNull()
        ->and($profil->ayants_droit)->toBeNull();
});

test('la modification enregistre une image de piece et un contrat', function () {
    $user = utilisateurAvecRoles(['super_admin']);
    $profil = Profil::query()->create([
        'matricule' => 'T-DOC-1',
        'prenom' => 'Awa',
        'nom' => 'Thiam',
        'statut' => 'actif',
    ]);

    $this->actingAs($user)
        ->put('/profils/'.$profil->id, [
            'nom' => 'Thiam',
            'prenom' => 'Awa',
            'matricule' => 'T-DOC-1',
            'piece_identite' => Illuminate\Http\UploadedFile::fake()->image('cni.jpg'),
            'document_contrat' => Illuminate\Http\UploadedFile::fake()->create('contrat.pdf', 120, 'application/pdf'),
        ])
        ->assertRedirect(route('profils.show', $profil));

    $profil->refresh();

    expect($profil->piece_identite_nom)->toBe('cni.jpg')
        ->and($profil->document_contrat_nom)->toBe('contrat.pdf')
        ->and($profil->piece_identite_chemin)->not->toBeNull();

    Illuminate\Support\Facades\Storage::disk('local')->assertExists($profil->piece_identite_chemin);
    Illuminate\Support\Facades\Storage::disk('local')->assertExists($profil->document_contrat_chemin);
});

test('la photo d identite est visible sur la fiche', function () {
    $user = utilisateurAvecRoles(['super_admin']);
    $profil = Profil::query()->create([
        'matricule' => 'T-PHOTO-1',
        'prenom' => 'Awa',
        'nom' => 'Thiam',
        'statut' => 'actif',
    ]);

    $this->actingAs($user)
        ->post(route('profils.documents.store', $profil), [
            'photo_identite' => Illuminate\Http\UploadedFile::fake()->image('photo.jpg', 80, 80),
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $profil->refresh();

    expect($profil->photo_identite_nom)->toBe('photo.jpg');

    $this->get(route('profils.documents.show', [$profil, 'photo']))
        ->assertOk()
        ->assertHeader('content-type', 'image/jpeg');
});

test('le contrat est enregistre des le depot', function () {
    $user = utilisateurAvecRoles(['super_admin']);
    $profil = Profil::query()->create([
        'matricule' => 'T-DOC-3',
        'prenom' => 'Awa',
        'nom' => 'Sow',
        'statut' => 'actif',
    ]);

    $this->actingAs($user)
        ->post(route('profils.documents.store', $profil), [
            'document_contrat' => Illuminate\Http\UploadedFile::fake()->create('contrat-travail.pdf', 80, 'application/pdf'),
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $profil->refresh();

    expect($profil->document_contrat_nom)->toBe('contrat-travail.pdf');
    Illuminate\Support\Facades\Storage::disk('local')->assertExists($profil->document_contrat_chemin);
});

test('un contrat au mauvais format est refuse', function () {
    $user = utilisateurAvecRoles(['super_admin']);
    $profil = Profil::query()->create([
        'matricule' => 'T-DOC-4',
        'prenom' => 'Awa',
        'nom' => 'Diop',
        'statut' => 'actif',
    ]);

    $this->actingAs($user)
        ->from(route('profils.edit', $profil))
        ->post(route('profils.documents.store', $profil), [
            'document_contrat' => Illuminate\Http\UploadedFile::fake()->create('contrat.docx', 20, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document'),
        ])
        ->assertRedirect(route('profils.edit', $profil))
        ->assertSessionHasErrors('document_contrat');

    expect($profil->fresh()->document_contrat_nom)->toBeNull();
});

test('la recherche prenom et nom retrouve le profil cree', function () {
    $user = utilisateurAvecRoles(['super_admin']);
    Profil::query()->create([
        'matricule' => 'T-SEARCH-1',
        'prenom' => 'Moustapha',
        'nom' => 'FAYE',
        'email' => 'moustapha.faye.search@cofina.test',
        'statut' => 'actif',
    ]);
    Profil::query()->create([
        'matricule' => 'T-SEARCH-2',
        'prenom' => 'Awa',
        'nom' => 'FAYE',
        'email' => 'awa.faye.search@cofina.test',
        'statut' => 'actif',
    ]);

    $this->actingAs($user)
        ->get('/profils?search='.urlencode('Moustapha FAYE'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('profils/Index')
            ->has('profils.data', 1)
            ->where('profils.data.0.prenom', 'Moustapha')
            ->where('profils.data.0.nom', 'FAYE')
        );
});

test('un document depose depuis la fiche est visible', function () {
    $user = utilisateurAvecRoles(['super_admin']);
    $profil = Profil::query()->create([
        'matricule' => 'T-DOC-2',
        'prenom' => 'Awa',
        'nom' => 'Ba',
        'statut' => 'actif',
    ]);

    $this->actingAs($user)
        ->post(route('profils.documents.store', $profil), [
            'piece_identite' => Illuminate\Http\UploadedFile::fake()->image('cni-fiche.jpg', 40, 40),
        ])
        ->assertRedirect();

    $profil->refresh();

    expect($profil->piece_identite_nom)->toBe('cni-fiche.jpg');

    $this->get(route('profils.documents.show', [$profil, 'piece-identite']))
        ->assertOk()
        ->assertHeader('content-type', 'image/jpeg');
});

test('un autre document s ajoute sans remplacer la piece ni le contrat', function () {
    Illuminate\Support\Facades\Storage::fake('local');
    $user = utilisateurAvecRoles(['super_admin']);
    $profil = Profil::query()->create([
        'matricule' => 'T-DOC-3',
        'prenom' => 'Awa',
        'nom' => 'Ba',
        'statut' => 'actif',
        'piece_identite_nom' => 'cni.pdf',
        'piece_identite_chemin' => 'profils/existant/cni.pdf',
        'document_contrat_nom' => 'contrat.pdf',
        'document_contrat_chemin' => 'profils/existant/contrat.pdf',
    ]);

    $this->actingAs($user)
        ->post(route('profils.documents.store', $profil), [
            'autre_document' => Illuminate\Http\UploadedFile::fake()->create('cv.pdf', 40, 'application/pdf'),
            'autre_libelle' => 'CV',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $profil->refresh();
    $annexe = $profil->documentsAnnexes()->first();

    expect($profil->piece_identite_nom)->toBe('cni.pdf')
        ->and($profil->document_contrat_nom)->toBe('contrat.pdf')
        ->and($annexe)->not->toBeNull()
        ->and($annexe->libelle)->toBe('CV')
        ->and($annexe->nom)->toBe('cv.pdf');

    Illuminate\Support\Facades\Storage::disk('local')->assertExists($annexe->chemin);

    $this->get(route('profils.documents.annexes.show', [$profil, $annexe]))
        ->assertOk();
});

test('un cv s ajoute sans remplacer les autres pieces et un document deja depose peut le devenir', function () {
    Illuminate\Support\Facades\Storage::fake('local');
    $user = utilisateurAvecRoles(['super_admin']);
    $profil = Profil::query()->create([
        'matricule' => 'T-CV-1',
        'prenom' => 'Awa',
        'nom' => 'Ba',
        'statut' => 'actif',
        'piece_identite_nom' => 'cni.pdf',
        'piece_identite_chemin' => 'profils/existant/cni.pdf',
        'document_contrat_nom' => 'contrat.pdf',
        'document_contrat_chemin' => 'profils/existant/contrat.pdf',
    ]);

    $this->actingAs($user)
        ->post(route('profils.documents.store', $profil), [
            'autre_document' => Illuminate\Http\UploadedFile::fake()->create('Receipt-2418-2747.pdf', 40, 'application/pdf'),
            'autre_libelle' => 'Reçu',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $annexe = $profil->documentsAnnexes()->first();
    expect($profil->fresh()->cv_document_id)->toBeNull();

    $this->post(route('profils.documents.annexes.cv', [$profil, $annexe]))
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect($profil->fresh()->cv_document_id)->toBe($annexe->id)
        ->and($annexe->fresh()->nom)->toBe('Receipt-2418-2747.pdf')
        ->and($annexe->fresh()->libelle)->toBe('Reçu');

    $this->post(route('profils.documents.store', $profil), [
        'cv' => Illuminate\Http\UploadedFile::fake()->create('parcours.pdf', 30, 'application/pdf'),
    ])->assertRedirect()->assertSessionHasNoErrors();

    $profil->refresh();
    expect($profil->piece_identite_nom)->toBe('cni.pdf')
        ->and($profil->document_contrat_nom)->toBe('contrat.pdf')
        ->and($profil->cv_nom)->toBe('parcours.pdf')
        ->and($profil->cv_document_id)->toBeNull();

    Illuminate\Support\Facades\Storage::disk('local')->assertExists($profil->cv_chemin);
    Illuminate\Support\Facades\Storage::disk('local')->assertExists($annexe->chemin);

    $this->get(route('profils.documents.show', [$profil, 'cv']))->assertOk();
});

test('un collaborateur consulte sa propre fiche sans gerer les autres', function () {
    $user = utilisateurAvecRoles([]);
    $profil = Profil::query()->create([
        'matricule' => 'T-MOI-1',
        'prenom' => 'Awa',
        'nom' => 'Ba',
        'statut' => 'actif',
        'email' => $user->email,
    ]);
    $autre = Profil::query()->create([
        'matricule' => 'T-AUTRE-1',
        'prenom' => 'Moussa',
        'nom' => 'Diop',
        'statut' => 'actif',
        'email' => 'autre.fiche@cofina.test',
    ]);

    $this->actingAs($user)
        ->get(route('profils.show', $profil))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('profils/Show')
            ->where('peutGerer', false)
            ->where('profil.id', $profil->id)
            ->missing('profil.remunerations.0')
        );

    $this->get(route('profils.show', $autre))->assertForbidden();
    $this->get(route('profils.index'))->assertForbidden();
    $this->get(route('profils.edit', $profil))->assertForbidden();
    $this->get(route('profils.documents.show', [$profil, 'photo']))->assertNotFound();
});

test('une formation ou un certificat s ajoute sans modifier le diplome', function () {
    Illuminate\Support\Facades\Storage::fake('local');
    $user = utilisateurAvecRoles(['super_admin']);
    $profil = Profil::query()->create([
        'matricule' => 'T-FORM-1',
        'prenom' => 'Awa',
        'nom' => 'Ba',
        'statut' => 'actif',
        'diplome' => 'Bac +5',
    ]);

    $this->actingAs($user)
        ->post(route('profils.formations.store', $profil), [
            'type' => 'certificat',
            'intitule' => 'Excel avancé',
            'organisme' => 'COFINA',
            'annee' => 2024,
            'piece' => Illuminate\Http\UploadedFile::fake()->create('certificat.pdf', 40, 'application/pdf'),
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    $profil->refresh();
    $ligne = $profil->formations()->first();

    expect($profil->diplome)->toBe('Bac +5')
        ->and($ligne)->not->toBeNull()
        ->and($ligne->type)->toBe('certificat')
        ->and($ligne->intitule)->toBe('Excel avancé')
        ->and($ligne->organisme)->toBe('COFINA')
        ->and($ligne->annee)->toBe(2024);

    Illuminate\Support\Facades\Storage::disk('local')->assertExists($ligne->piece_chemin);

    $this->get(route('profils.show', $profil))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('profil.diplome', 'Bac +5')
            ->where('profil.formations.0.intitule', 'Excel avancé')
            ->where('profil.formations.0.type_label', 'Certificat')
        );
});

test('un profil habilite ajoute une remuneration a un profil existant', function () {
    $user = utilisateurAvecRoles(['super_admin']);
    $profil = Profil::query()->create([
        'matricule' => 'T-REM-1',
        'prenom' => 'Awa',
        'nom' => 'Ndiaye',
        'statut' => 'actif',
    ]);

    ProfilRemuneration::query()->create([
        'profil_id' => $profil->id,
        'date_effet' => '2026-01-01',
        'nouveau_brut' => 300000,
        'nouveau_net' => 250000,
        'motif' => ProfilRemuneration::MOTIF_EMBAUCHE,
    ]);

    $this->actingAs($user)
        ->post(route('profils.remunerations.store', $profil), [
            'date_effet' => '2026-11-09',
            'nouveau_brut' => 350000,
            'nouveau_net' => 280000,
            'motif' => 'augmentation',
            'commentaire' => 'Révision annuelle',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect(ProfilRemuneration::query()->where('profil_id', $profil->id)->count())->toBe(2);

    $ligne = ProfilRemuneration::query()
        ->where('profil_id', $profil->id)
        ->where('motif', ProfilRemuneration::MOTIF_AUGMENTATION)
        ->first();

    expect($ligne)->not->toBeNull()
        ->and((float) $ligne->ancien_brut)->toBe(300000.0)
        ->and((float) $ligne->nouveau_brut)->toBe(350000.0)
        ->and((float) $ligne->ancien_net)->toBe(250000.0)
        ->and($ligne->commentaire)->toBe('Révision annuelle');

    $this->assertDatabaseHas('profil_remunerations', [
        'profil_id' => $profil->id,
        'motif' => ProfilRemuneration::MOTIF_EMBAUCHE,
        'nouveau_brut' => 300000,
    ]);
});

test('un gestionnaire rh ne peut pas ajouter de remuneration', function () {
    $rh = utilisateurAvecRoles(['rh']);
    $filiale = Filiale::query()->create([
        'nom' => 'Cofina Remuneration',
        'actif' => true,
    ]);
    $rh->filiales()->attach($filiale->id);

    $profil = Profil::query()->create([
        'matricule' => 'T-REM-2',
        'prenom' => 'Moussa',
        'nom' => 'Ba',
        'statut' => 'actif',
        'filiale_id' => $filiale->id,
    ]);

    $this->actingAs($rh)
        ->post(route('profils.remunerations.store', $profil), [
            'date_effet' => '2026-11-09',
            'nouveau_brut' => 400000,
            'nouveau_net' => 320000,
            'motif' => 'embauche',
        ])
        ->assertForbidden();

    expect(ProfilRemuneration::query()->where('profil_id', $profil->id)->count())->toBe(0);
});

test('un rh delegue peut ajouter une remuneration', function () {
    $delegue = utilisateurAvecRoles(['rh', 'rh_remuneration']);
    $filiale = Filiale::query()->create([
        'nom' => 'Cofina Delegation',
        'actif' => true,
    ]);
    $delegue->filiales()->attach($filiale->id);

    $profil = Profil::query()->create([
        'matricule' => 'T-REM-3',
        'prenom' => 'Aissatou',
        'nom' => 'Fall',
        'statut' => 'actif',
        'filiale_id' => $filiale->id,
    ]);

    $this->actingAs($delegue)
        ->post(route('profils.remunerations.store', $profil), [
            'date_effet' => '2026-11-09',
            'nouveau_brut' => 400000,
            'nouveau_net' => 320000,
            'motif' => 'embauche',
        ])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    expect(ProfilRemuneration::query()->where('profil_id', $profil->id)->count())->toBe(1);
});

test('le responsable rh peut deleguer remuneration et performance separement', function () {
    $responsable = utilisateurAvecRoles(['responsable_rh']);
    $membre = utilisateurAvecRoles(['rh']);

    $this->actingAs($responsable)
        ->get(route('profils.delegation-remuneration'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('profils/DelegationRemuneration')
            ->has('candidats')
            ->has('role_remuneration')
            ->has('role_performance')
        );

    $this->actingAs($responsable)
        ->put(route('profils.delegation-remuneration.update', $membre), [
            'perimetre' => 'remuneration',
            'delegue' => true,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($membre->fresh()->isRhRemuneration())->toBeTrue()
        ->and($membre->fresh()->peutGererRemuneration())->toBeTrue()
        ->and($membre->fresh()->peutGererPerformance())->toBeFalse();

    $this->actingAs($responsable)
        ->put(route('profils.delegation-remuneration.update', $membre), [
            'perimetre' => 'performance',
            'delegue' => true,
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    expect($membre->fresh()->isRhPerformance())->toBeTrue()
        ->and($membre->fresh()->peutGererPerformance())->toBeTrue();
});

test('un gestionnaire rh ne peut pas deleguer la remuneration', function () {
    $rh = utilisateurAvecRoles(['rh']);

    $this->actingAs($rh)
        ->get(route('profils.delegation-remuneration'))
        ->assertForbidden();
});

test('lit gere les profils sans les salaires ni les evaluations', function () {
    $it = utilisateurAvecRoles(['it']);
    $filiale = Filiale::query()->create([
        'nom' => 'Cofina IT Profils',
        'actif' => true,
    ]);
    $profil = Profil::query()->create([
        'matricule' => 'T-IT-1',
        'prenom' => 'Awa',
        'nom' => 'Ba',
        'statut' => 'actif',
        'filiale_id' => $filiale->id,
    ]);

    $this->actingAs($it)
        ->get(route('profils.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('profils/Index'));

    $this->get(route('profils.create'))->assertOk();
    $this->get(route('profils.show', $profil))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->where('peutGerer', true)
            ->missing('profil.remunerations.0')
            ->missing('profil.evaluations.0')
        );
    $this->get(route('profils.edit', $profil))->assertOk();
    $this->get(route('profils.import'))->assertOk();
    $this->get(route('profils.mouvements.index'))->assertOk();
    $this->get(route('profils.remunerations.import'))->assertForbidden();
    $this->get(route('profils.performances.import'))->assertForbidden();
    $this->get(route('profils.documents.a-valider'))->assertForbidden();
});

test('la modification accepte un mode de travail importe en toutes lettres', function () {
    $user = utilisateurAvecRoles(['responsable_rh']);
    $profil = Profil::query()->create([
        'matricule' => 'T-MODE-1',
        'prenom' => 'Racky',
        'nom' => 'Ndoye',
        'email' => 'racky.mode@cofina.test',
        'statut' => 'actif',
        'type_contrat' => 'CDI',
        'mode_travail' => 'Présentiel',
        'statut_professionnel' => 'Titulaire',
        'date_entree' => '2026-09-21',
    ]);

    $this->withoutVite()
        ->actingAs($user)
        ->get(route('profils.edit', $profil))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('profils/Edit')
            ->where('profil.mode_travail', 'presentiel')
            ->where('profil.statut_professionnel', 'actif')
        );

    $this->actingAs($user)
        ->put(route('profils.update', $profil), [
            'nom' => 'Ndoye',
            'prenom' => 'Racky',
            'matricule' => 'T-MODE-1',
            'email' => 'racky.mode@cofina.test',
            'type_contrat' => 'CDI',
            'mode_travail' => 'Présentiel',
            'statut_professionnel' => 'Titulaire',
            'date_entree' => '2026-09-21',
        ])
        ->assertRedirect(route('profils.show', $profil));

    expect($profil->fresh()->mode_travail)->toBe('presentiel')
        ->and($profil->fresh()->statut_professionnel)->toBe('actif');
});

test('un administrateur ne peut pas deleguer la remuneration', function () {
    $admin = utilisateurAvecRoles(['admin']);
    $filiale = Filiale::query()->create([
        'nom' => 'Cofina Admin Delegation',
        'actif' => true,
    ]);
    $admin->filiales()->attach($filiale->id);

    $this->actingAs($admin)
        ->get(route('profils.delegation-remuneration'))
        ->assertForbidden();
});
