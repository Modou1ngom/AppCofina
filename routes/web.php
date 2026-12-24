<?php

use App\Http\Controllers\AgenceController;
use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\AvanceSalaireBaremeController;
use App\Http\Controllers\AvanceSalaireDemandeController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartementController;
use App\Http\Controllers\DirectionController;
use App\Http\Controllers\EnqueteSatisfactionController;
use App\Http\Controllers\FilialeController;
use App\Http\Controllers\HabilitationController;
use App\Http\Controllers\ProfilController;
use App\Http\Controllers\ProfilMouvementController;
use App\Http\Controllers\ProfilPointageController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\SigAlertesDoublonsController;
use App\Http\Controllers\SigDetectionAutomatiqueController;
use App\Http\Controllers\SigEncoursConformiteController;
use App\Http\Controllers\SigLookupController;
use App\Http\Controllers\SigParametreController;
use App\Http\Controllers\SigPersonneLieeController;
use App\Http\Controllers\SigStaffController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('login');
})->name('home');

// Enquête de satisfaction IT — accessible sans authentification (lien partagé au staff)
Route::prefix('enquete-satisfaction')->name('enquete-satisfaction.')->group(function () {
    Route::get('/', [EnqueteSatisfactionController::class, 'create'])->name('create');
    Route::post('/', [EnqueteSatisfactionController::class, 'store'])
        ->middleware('throttle:10,1')
        ->name('store');
    Route::get('/merci', [EnqueteSatisfactionController::class, 'merci'])->name('merci');
});

Route::get('dashboard', [DashboardController::class, 'index'])->middleware(['auth', 'verified'])->name('dashboard');

// Route pour le changement de mot de passe obligatoire
Route::middleware(['auth'])->group(function () {
    Route::get('password/change', [\App\Http\Controllers\ChangePasswordController::class, 'show'])->name('password.change');
    Route::post('password/change', [\App\Http\Controllers\ChangePasswordController::class, 'update'])->name('password.change.update');
    Route::get('security/audit-logs', [\App\Http\Controllers\AuditLogController::class, 'index'])
        ->name('security.audit-logs')
        ->middleware('role:admin,audit,direction_audit');
});

require __DIR__.'/settings.php';

// Routes pour les profils - Admin, IT, gestionnaire RH et responsable RH
Route::middleware(['auth'])->group(function () {
    Route::get('profils/remunerations/import', [\App\Http\Controllers\RemunerationImportController::class, 'create'])->name('profils.remunerations.import')->middleware('role:responsable_rh,responsable-rh,rh_remuneration');
    Route::get('profils/remunerations/modele', [\App\Http\Controllers\RemunerationImportController::class, 'modele'])->name('profils.remunerations.modele')->middleware('role:responsable_rh,responsable-rh,rh_remuneration');
    Route::post('profils/remunerations/import', [\App\Http\Controllers\RemunerationImportController::class, 'store'])->name('profils.remunerations.import.store')->middleware('role:responsable_rh,responsable-rh,rh_remuneration');
    Route::get('profils/performances/import', [\App\Http\Controllers\PerformanceImportController::class, 'create'])->name('profils.performances.import')->middleware('role:responsable_rh,responsable-rh,rh_performance');
    Route::get('profils/performances/modele', [\App\Http\Controllers\PerformanceImportController::class, 'modele'])->name('profils.performances.modele')->middleware('role:responsable_rh,responsable-rh,rh_performance');
    Route::post('profils/performances/import', [\App\Http\Controllers\PerformanceImportController::class, 'store'])->name('profils.performances.import.store')->middleware('role:responsable_rh,responsable-rh,rh_performance');
    Route::get('profils/delegation-remuneration', [\App\Http\Controllers\RemunerationDelegationController::class, 'index'])
        ->name('profils.delegation-remuneration')
        ->middleware('role:responsable_rh,responsable-rh');
    Route::put('profils/delegation-remuneration/{user}', [\App\Http\Controllers\RemunerationDelegationController::class, 'update'])
        ->name('profils.delegation-remuneration.update')
        ->middleware('role:responsable_rh,responsable-rh');
    Route::get('profils/import', [ProfilController::class, 'showImport'])->name('profils.import')->middleware('role:admin,it,rh,responsable_rh,responsable-rh');
    Route::get('profils/import/modele', [ProfilController::class, 'modeleImport'])->name('profils.import.modele')->middleware('role:admin,it,rh,responsable_rh,responsable-rh');
    Route::post('profils/import', [ProfilController::class, 'import'])->name('profils.import.store')->middleware('role:admin,it,rh,responsable_rh,responsable-rh');
    Route::get('profils/export', [ProfilController::class, 'export'])->name('profils.export')->middleware('role:admin,it,rh,responsable_rh,responsable-rh');
    Route::get('profils/revue-acces/export', [ProfilController::class, 'exportRevueAcces'])->name('profils.revue-acces.export')->middleware('role:it');
    Route::get('profils/pointage', [ProfilPointageController::class, 'index'])
        ->name('profils.pointage')
        ->middleware('role:admin,rh,it');
    Route::post('profils/{profil}/pointage', [ProfilPointageController::class, 'confirmer'])
        ->name('profils.pointage.confirmer')
        ->middleware('role:admin,it');
    Route::middleware('role:it,rh,responsable_rh,responsable-rh')->group(function () {
        Route::get('profils/mouvements/export', [ProfilMouvementController::class, 'export'])->name('profils.mouvements.export');
        Route::get('profils/mouvements/import', [ProfilMouvementController::class, 'createImport'])->name('profils.mouvements.import');
        Route::get('profils/mouvements/modele', [ProfilMouvementController::class, 'modeleImport'])->name('profils.mouvements.modele');
        Route::post('profils/mouvements/import', [ProfilMouvementController::class, 'storeImport'])->name('profils.mouvements.import.store');
        Route::get('profils/mouvements', [ProfilMouvementController::class, 'index'])->name('profils.mouvements.index');
        Route::get('profils/mouvements/depart', [ProfilMouvementController::class, 'createDepart'])->name('profils.mouvements.depart');
        Route::post('profils/mouvements/depart', [ProfilMouvementController::class, 'storeDepart'])->name('profils.mouvements.depart.store');
        Route::get('profils/mouvements/changement-poste', [ProfilMouvementController::class, 'createChangementPoste'])->name('profils.mouvements.changement-poste');
        Route::post('profils/mouvements/changement-poste', [ProfilMouvementController::class, 'storeChangementPoste'])->name('profils.mouvements.changement-poste.store');
        Route::get('profils/parcours/export', [\App\Http\Controllers\ParcoursController::class, 'export'])->name('profils.parcours.export');
        Route::get('profils/parcours/import', [\App\Http\Controllers\ParcoursController::class, 'createImport'])->name('profils.parcours.import');
        Route::get('profils/parcours/modele', [\App\Http\Controllers\ParcoursController::class, 'modele'])->name('profils.parcours.modele');
        Route::post('profils/parcours/import', [\App\Http\Controllers\ParcoursController::class, 'storeImport'])->name('profils.parcours.import.store');
        Route::get('profils/parcours', [\App\Http\Controllers\ParcoursController::class, 'index'])->name('profils.parcours.index');
    });
    Route::get('profils/documents-a-valider', [\App\Http\Controllers\ProfilDocumentAdministratifController::class, 'index'])
        ->name('profils.documents.a-valider')
        ->middleware('role:rh,responsable_rh,responsable-rh');
    Route::post('profils/{profil}/documents', [ProfilController::class, 'enregistrerDocument'])
        ->name('profils.documents.store')
        ->middleware('role:admin,it,rh,responsable_rh,responsable-rh');
    Route::post('profils/{profil}/documents-administratifs', [\App\Http\Controllers\ProfilDocumentAdministratifController::class, 'store'])
        ->name('profils.documents-administratifs.store');
    Route::get('profils/{profil}/documents/annexes/{document}', [ProfilController::class, 'voirDocumentAnnexe'])
        ->name('profils.documents.annexes.show');
    Route::delete('profils/{profil}/documents/annexes/{document}', [ProfilController::class, 'supprimerDocumentAnnexe'])
        ->name('profils.documents.annexes.destroy')
        ->middleware('role:admin,it,rh,responsable_rh,responsable-rh');
    Route::delete('profils/{profil}/documents-administratifs/{document}', [\App\Http\Controllers\ProfilDocumentAdministratifController::class, 'detruire'])
        ->name('profils.documents-administratifs.destroy');
    Route::post('profils/{profil}/documents/annexes/{document}/valider', [\App\Http\Controllers\ProfilDocumentAdministratifController::class, 'valider'])
        ->name('profils.documents.annexes.valider')
        ->middleware('role:rh,responsable_rh,responsable-rh');
    Route::post('profils/{profil}/documents/annexes/{document}/refuser', [\App\Http\Controllers\ProfilDocumentAdministratifController::class, 'refuser'])
        ->name('profils.documents.annexes.refuser')
        ->middleware('role:rh,responsable_rh,responsable-rh');
    Route::post('profils/{profil}/documents/annexes/{document}/cv', [ProfilController::class, 'definirCv'])
        ->name('profils.documents.annexes.cv')
        ->middleware('role:admin,it,rh,responsable_rh,responsable-rh');
    Route::post('profils/{profil}/formations', [ProfilController::class, 'enregistrerFormation'])
        ->name('profils.formations.store')
        ->middleware('role:admin,it,rh,responsable_rh,responsable-rh');
    Route::delete('profils/{profil}/formations/{formation}', [ProfilController::class, 'supprimerFormation'])
        ->name('profils.formations.destroy')
        ->middleware('role:admin,it,rh,responsable_rh,responsable-rh');
    Route::get('profils/{profil}/formations/{formation}/piece', [ProfilController::class, 'voirPieceFormation'])
        ->name('profils.formations.piece');
    Route::post('profils/{profil}/n-plus-1', [ProfilController::class, 'definirNPlus1'])
        ->name('profils.n-plus-1')
        ->middleware('role:admin,it,rh,responsable_rh,responsable-rh');
    Route::post('profils/{profil}/remunerations', [ProfilController::class, 'enregistrerRemuneration'])
        ->name('profils.remunerations.store')
        ->middleware('role:responsable_rh,responsable-rh,rh_remuneration');
    Route::get('profils/{profil}/documents/{type}', [ProfilController::class, 'voirDocument'])
        ->name('profils.documents.show');
    Route::resource('profils', ProfilController::class)->except(['show'])->middleware('role:admin,it,rh,responsable_rh,responsable-rh');
    Route::get('profils/{profil}', [ProfilController::class, 'show'])->name('profils.show');
    Route::resource('roles', RoleController::class)->middleware('role:admin');
    Route::resource('directions', DirectionController::class)->except(['index', 'show'])->middleware('role:it');
    Route::resource('directions', DirectionController::class)->only(['index', 'show'])->middleware('role:admin,rh,responsable_rh,responsable-rh,it');
    Route::resource('departements', DepartementController::class)->except(['index', 'show'])->middleware('role:it');
    Route::resource('departements', DepartementController::class)->only(['index', 'show'])->middleware('role:admin,rh,responsable_rh,responsable-rh,it');
    Route::resource('services', ServiceController::class)->except(['index', 'show'])->middleware('role:it');
    Route::resource('services', ServiceController::class)->only(['index', 'show'])->middleware('role:admin,rh,responsable_rh,responsable-rh,it');
    Route::resource('agences', AgenceController::class)->except(['index', 'show'])->middleware('role:it');
    Route::resource('agences', AgenceController::class)->only(['index', 'show'])->middleware('role:admin,rh,responsable_rh,responsable-rh,it');
    Route::resource('filiales', FilialeController::class)->middleware('role:super_admin');
    Route::resource('applications', ApplicationController::class)
        ->middleware('role:admin')
        ->names([
            'index' => 'applications.index',
            'create' => 'applications.create',
            'store' => 'applications.store',
            'show' => 'applications.show',
            'edit' => 'applications.edit',
            'update' => 'applications.update',
            'destroy' => 'applications.destroy',
        ]);

    Route::prefix('avances-salaire')->name('avances-salaire.')->group(function () {
        Route::get('/', [AvanceSalaireDemandeController::class, 'index'])->name('index');
        Route::get('/create', [AvanceSalaireDemandeController::class, 'create'])->name('create');
        Route::post('/', [AvanceSalaireDemandeController::class, 'store'])->name('store');
        Route::get('/validation-rh', [AvanceSalaireDemandeController::class, 'validationRh'])
            ->middleware('role:admin,rh')
            ->name('validation-rh');
        Route::redirect('/integration-rh', '/avances-salaire/validation-rh');
        Route::get('/validation-finance', [AvanceSalaireDemandeController::class, 'validationFinance'])
            ->middleware('role:admin,finance,md')
            ->name('validation-finance');
        Route::get('/parametrage', [AvanceSalaireBaremeController::class, 'index'])
            ->middleware('role:admin,rh')
            ->name('parametrage.index');
        Route::post('/parametrage', [AvanceSalaireBaremeController::class, 'store'])
            ->middleware('role:admin,rh')
            ->name('parametrage.store');
        Route::patch('/parametrage/{bareme}', [AvanceSalaireBaremeController::class, 'update'])
            ->middleware('role:admin,rh')
            ->name('parametrage.update');
        Route::delete('/parametrage/{bareme}', [AvanceSalaireBaremeController::class, 'destroy'])
            ->middleware('role:admin,rh')
            ->name('parametrage.destroy');
        Route::get('/{avance_salaire_demande}', [AvanceSalaireDemandeController::class, 'show'])->name('show');
        Route::patch('/{avance_salaire_demande}', [AvanceSalaireDemandeController::class, 'update'])->name('update');
        Route::delete('/{avance_salaire_demande}', [AvanceSalaireDemandeController::class, 'destroy'])
            ->middleware('role:admin')
            ->name('destroy');
        Route::post('/{avance_salaire_demande}/soumettre', [AvanceSalaireDemandeController::class, 'soumettre'])->name('soumettre');
        Route::post('/{avance_salaire_demande}/decision-rh', [AvanceSalaireDemandeController::class, 'decisionRh'])
            ->middleware('role:admin,rh')
            ->name('decision-rh');
        Route::post('/{avance_salaire_demande}/decision-finance', [AvanceSalaireDemandeController::class, 'decisionFinance'])
            ->middleware('role:admin,finance')
            ->name('decision-finance');
        Route::post('/{avance_salaire_demande}/reprendre', [AvanceSalaireDemandeController::class, 'reprendre'])
            ->middleware('role:admin,rh,finance,md')
            ->name('reprendre');
        Route::post('/{avance_salaire_demande}/signature', [AvanceSalaireDemandeController::class, 'signer'])->name('signature');
    });

    Route::prefix('suivi-signature')->name('suivi-signature.')->group(function () {
        Route::get('parametrage', [SigParametreController::class, 'edit'])
            ->middleware('role:admin,conformite')
            ->name('parametrage.edit');
        Route::put('parametrage', [SigParametreController::class, 'update'])
            ->middleware('role:admin,conformite')
            ->name('parametrage.update');
        Route::get('lookup-client', [SigLookupController::class, 'lookupFormRedirect'])->name('lookup-client.get');
        Route::post('lookup-client', [SigLookupController::class, 'lookup'])->name('lookup-client');
        Route::post('personne-liee/resolve-matricule', [SigLookupController::class, 'resolvePersonneLieeParMatricule'])
            ->name('personne-liee.resolve-matricule');
        Route::get('mes-personnes-liees', [SigStaffController::class, 'mesPersonnesLiees'])->name('staff.mes-personnes-liees');
        Route::get('staff/manuel/create', [SigStaffController::class, 'createManuel'])
            ->middleware('role:admin,conformite')
            ->name('staff.manuel.create');
        Route::post('staff/manuel', [SigStaffController::class, 'storeManuel'])
            ->middleware('role:admin,conformite')
            ->name('staff.manuel.store');
        Route::post('staff/ma-fiche/initialiser', [SigStaffController::class, 'initialiserMaFiche'])->name('staff.ma-fiche.initialiser');
        Route::post('staff/ma-fiche/synchroniser-client-si', [SigStaffController::class, 'synchroniserMaFicheClientSi'])
            ->name('staff.ma-fiche.synchroniser-client-si');
        Route::get('conformite/rapport-encours', [SigEncoursConformiteController::class, 'rapport'])->name('conformite.rapport-encours');
        Route::get('conformite/rapport-encours/export', [SigEncoursConformiteController::class, 'exportCsv'])->name('conformite.rapport-encours.export');
        Route::get('detection-automatique', [SigDetectionAutomatiqueController::class, 'index'])
            ->middleware('role:admin,conformite')
            ->name('detection-automatique');
        Route::post('detection-automatique/lier', [SigDetectionAutomatiqueController::class, 'lier'])
            ->middleware('role:admin,conformite')
            ->name('detection-automatique.lier');
        Route::get('alertes-doublons', [SigAlertesDoublonsController::class, 'index'])
            ->middleware('role:admin,conformite')
            ->name('alertes-doublons');
        Route::post('staff/{staff}/conformite-encours/commentaire', [SigEncoursConformiteController::class, 'storeCommentaire'])
            ->name('staff.conformite-encours.commentaire');
        Route::get('staff/{staff}/lier-personnes', [SigStaffController::class, 'lierPersonnes'])->name('staff.lier-personnes');
        Route::post('staff/{staff}/personnes-liees/detecter-auto', [SigStaffController::class, 'detecterEtLierClientsSi'])
            ->name('staff.personnes-liees.detecter-auto');
        Route::post('staff/{staff}/personnes-liees', [SigStaffController::class, 'attachPersonne'])->name('staff.personnes-liees.attach');
        Route::delete('staff/{staff}/personnes-liees/{personneLiee}', [SigStaffController::class, 'detachPersonne'])->name('staff.personnes-liees.detach');
        Route::resource('staff', SigStaffController::class);
        Route::resource('personnes-liees', SigPersonneLieeController::class)->parameters([
            'personnes-liees' => 'personneLiee',
        ]);
    });

    Route::resource('users', UserController::class)->middleware('role:admin');
    Route::post('users/{user}/toggle', [UserController::class, 'toggle'])->name('users.toggle')->middleware('role:admin');

    // Routes pour les habilitations - Accessibles selon les rôles
    // IMPORTANT: Cette route doit être définie AVANT la route resource pour éviter les conflits
    Route::get('habilitations/select-beneficiary', [HabilitationController::class, 'selectBeneficiary'])->name('habilitations.select-beneficiary');
    Route::get('api/habilitations/subordonnes', [HabilitationController::class, 'getSubordonnes'])->name('habilitations.api.subordonnes')->middleware('auth');
    Route::get('habilitations/espace-it', [HabilitationController::class, 'espaceIt'])->name('habilitations.espace-it')->middleware('role:admin,executeur_it,it');
    Route::resource('habilitations', HabilitationController::class)->except(['edit', 'update']);
    Route::get('habilitations/{habilitation}/edit', [HabilitationController::class, 'edit'])->name('habilitations.edit');
    Route::get('habilitations/{habilitation}/etape2', [HabilitationController::class, 'etape2'])->name('habilitations.etape2');
    Route::put('habilitations/{habilitation}/etape2', [HabilitationController::class, 'updateEtape2'])->name('habilitations.update-etape2');
    Route::get('habilitations/{habilitation}/etape3', [HabilitationController::class, 'etape3'])->name('habilitations.etape3');
    Route::post('habilitations/{habilitation}/valider-etape3', [HabilitationController::class, 'validerEtape3'])->name('habilitations.valider-etape3');
    Route::get('habilitations/{habilitation}/etape4', [HabilitationController::class, 'etape4'])->name('habilitations.etape4');
    Route::post('habilitations/{habilitation}/valider-etape4', [HabilitationController::class, 'validerEtape4'])->name('habilitations.valider-etape4');
    Route::get('habilitations/{habilitation}/etape5', [HabilitationController::class, 'etape5'])->name('habilitations.etape5')->middleware('role:controle');
    Route::post('habilitations/{habilitation}/valider-etape5', [HabilitationController::class, 'validerEtape5'])->name('habilitations.valider-etape5')->middleware('role:controle');
    Route::post('habilitations/{habilitation}/prendre-en-charge', [HabilitationController::class, 'prendreEnCharge'])->name('habilitations.prendre-en-charge')->middleware('role:admin,executeur_it,it');
    Route::get('habilitations/{habilitation}/etape6', [HabilitationController::class, 'etape6'])->name('habilitations.etape6')->middleware('role:admin,executeur_it,it');
    Route::post('habilitations/{habilitation}/executer-etape6', [HabilitationController::class, 'executerEtape6'])->name('habilitations.executer-etape6')->middleware('role:admin,executeur_it,it');
    Route::get('habilitations/{habilitation}/pdf', [HabilitationController::class, 'downloadPdf'])->name('habilitations.pdf');

    // MODULE DE GESTION DES MISSIONS
    Route::prefix('missions')->name('missions.')->group(function () {
        
        // ACCÈS COLLABORATEURS ET MANAGERS ---
        Route::get('/', [\App\Http\Controllers\MissionController::class, 'index'])->name('index');
        Route::get('/create', [\App\Http\Controllers\MissionController::class, 'create'])->name('create');
        Route::post('/', [\App\Http\Controllers\MissionController::class, 'store'])->name('store');

        // Files d'attente métiers (avant /{mission})
        Route::get('/validation/rh', [\App\Http\Controllers\MissionController::class, 'vueRh'])->name('validation-rh');
        Route::get('/validation/rh-logistique', [\App\Http\Controllers\MissionController::class, 'vueRhLogistique'])->name('validation-rh-logistique');
        Route::get('/validation/signature-rrh', [\App\Http\Controllers\MissionController::class, 'vueSignatureRrh'])->name('validation-signature-rrh');
        Route::get('/validation/n1', [\App\Http\Controllers\MissionController::class, 'vueValidationN1'])->name('validation-n1');
        Route::get('/validation/dga', [\App\Http\Controllers\MissionController::class, 'vueDga'])->name('validation-dga');
        Route::get('/validation/md', [\App\Http\Controllers\MissionController::class, 'vueMd'])->name('validation-md');
        Route::get('/validation/facilities', [\App\Http\Controllers\MissionController::class, 'vueFacilities'])->middleware('logistique')->name('validation-facilities');
        Route::get('/validation/facilities/{mission}', [\App\Http\Controllers\MissionController::class, 'traitementFacilities'])->middleware('logistique')->name('traitement-facilities');
        Route::get('/validation/finance', [\App\Http\Controllers\MissionController::class, 'vueFinance'])->name('validation-finance');
        Route::get('/recap-logistique', [\App\Http\Controllers\MissionController::class, 'recapLogistique'])->name('recap-logistique');
        Route::get('/recap-logistique/export', [\App\Http\Controllers\MissionController::class, 'exporterRecapLogistique'])->name('recap-logistique.export');
        Route::get('/rapports', [\App\Http\Controllers\MissionController::class, 'vueRapportsMission'])->name('rapports');
        Route::get('/espace-missionnaire', [\App\Http\Controllers\MissionController::class, 'espaceMissionnaire'])->name('espace-missionnaire');
        Route::get('/traitees', [\App\Http\Controllers\MissionController::class, 'vueMissionsTraitees'])->name('traitees');
        Route::get('/traitees/recap', [\App\Http\Controllers\MissionController::class, 'recapMissionsTraitees'])->name('traitees-recap');
        Route::get('/traitees/recap/export', [\App\Http\Controllers\MissionController::class, 'exporterRecapMissionsTraitees'])->name('traitees-recap.export');

        Route::get('/{mission}', [\App\Http\Controllers\MissionController::class, 'show'])->name('show');

        // Actions du Workflow (6 niveaux)
        Route::post('/{mission}/valider', [\App\Http\Controllers\MissionController::class, 'valider'])->name('valider');
        Route::post('/{mission}/valider-dga', [\App\Http\Controllers\MissionController::class, 'validerDga'])->name('valider-dga');
        Route::post('/{mission}/valider-md', [\App\Http\Controllers\MissionController::class, 'validerMd'])->name('valider-md');
        Route::post('/{mission}/facilities', [\App\Http\Controllers\MissionController::class, 'marquerPriseEnChargeFacilities'])->middleware('logistique')->name('facilities');
        Route::post('/{mission}/valider-rh-logistique', [\App\Http\Controllers\MissionController::class, 'validerRhLogistique'])->name('valider-rh-logistique');
        Route::post('/{mission}/signer-ordre-rrh', [\App\Http\Controllers\MissionController::class, 'signerOrdreRrh'])->name('signer-ordre-rrh');
        Route::post('/{mission}/valider-finance', [\App\Http\Controllers\MissionController::class, 'validerLogistiqueFinance'])->name('valider-finance');
        Route::post('/{mission}/rapport', [\App\Http\Controllers\MissionController::class, 'soumettreRapportMission'])->name('soumettre-rapport');
        Route::post('/{mission}/valider-rapport', [\App\Http\Controllers\MissionController::class, 'validerRapportMission'])->name('valider-rapport');
        Route::post('/{mission}/modifier-duree', [\App\Http\Controllers\MissionController::class, 'modifierDureeMission'])->name('modifier-duree');
        Route::get('/{mission}/rapport-preview', [\App\Http\Controllers\MissionController::class, 'apercuRapportMission'])->name('rapport-preview');
        Route::get('/{mission}/rapport-pdf', [\App\Http\Controllers\MissionController::class, 'telechargerRapportPdf'])->name('rapport-pdf');
        Route::get('/{mission}/rapport-pieces/{pieceJointe}', [\App\Http\Controllers\MissionController::class, 'telechargerPieceJointeRapport'])->name('rapport-piece-jointe');
        Route::post('/{mission}/renvoyer', [\App\Http\Controllers\MissionController::class, 'renvoyer'])->name('renvoyer');
        Route::post('/{mission}/rejeter', [\App\Http\Controllers\MissionController::class, 'rejeter'])->name('rejeter');

        // GESTION DES IMPRESSIONS PDF ---
        Route::get('/{mission}/fiche-validation', [\App\Http\Controllers\MissionController::class, 'apercuFicheValidation'])->name('fiche-validation');
        Route::get('/{mission}/ordre-preview', [\App\Http\Controllers\MissionController::class, 'apercuOrdreMission'])->name('ordre-preview');
        Route::get('/{mission}/ordre-prolongation-preview', [\App\Http\Controllers\MissionController::class, 'apercuOrdreProlongation'])->name('ordre-prolongation-preview');
        Route::get('/{mission}/pdf', [\App\Http\Controllers\MissionController::class, 'telechargerPdf'])->name('pdf');

        // GESTION DES MODIFICATIONS
        Route::get('/{mission}/edit', [\App\Http\Controllers\MissionController::class, 'edit'])->name('edit');
        Route::put('/{mission}', [\App\Http\Controllers\MissionController::class, 'update'])->name('update');
        Route::delete('/{mission}', [\App\Http\Controllers\MissionController::class, 'destroy'])->name('destroy');

    });


    Route::prefix('enquete-satisfaction')->name('enquete-satisfaction.')->middleware('role:admin,executeur_it,it')->group(function () {
        Route::get('/reponses', [EnqueteSatisfactionController::class, 'index'])->name('index');
        Route::get('/rapport', [EnqueteSatisfactionController::class, 'rapport'])->name('rapport');
        Route::put('/reponses/{enqueteSatisfaction}/suivi', [EnqueteSatisfactionController::class, 'updateSuivi'])->name('suivi.update');
        Route::get('/reponses/{enqueteSatisfaction}', [EnqueteSatisfactionController::class, 'show'])->name('show');
    });
});
