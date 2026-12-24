<?php

namespace App\Http\Controllers;

use App\Models\Habilitation;
use App\Models\Profil;
use App\Models\Application;
use App\Models\Filiale;
use App\Models\Role;
use App\Models\User;
use App\Http\Controllers\Concerns\ResolvesHabilitationValidatorSignature;
use App\Services\HabilitationAccessService;
use App\Services\HabilitationNotificationService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Illuminate\Support\Facades\Auth;

class HabilitationController extends Controller
{
    use ResolvesHabilitationValidatorSignature;

    public function __construct(
        private HabilitationAccessService $habilitationAccess,
    ) {}


    /**
     * Liste toutes les demandes d'habilitation
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $user?->profilCollaborateurAssocie();
        $profil = $user?->profil;
        $filter = $request->query('filter', 'all'); // all, encours, termine, rejete

        $query = Habilitation::with([
            'requester:id,nom,prenom,matricule,n_plus_1_id,n_plus_2_id,filiale_id',
            'beneficiary:id,nom,prenom,matricule,n_plus_1_id,n_plus_2_id,filiale_id',
            'validatorN1:id,name',
            'validatorControl:id,name',
            'validatorN2:id,name',
            'executorIt:id,name',
        ]);

        // Super admin voit toutes les habilitations
        if ($user && $user->isSuperAdmin()) {
            // Pas de restriction pour le super admin
        }
        // Admin : périmètre filiale appliqué en fin de requête, même si le profil est aussi IT
        elseif ($user && $user->isAdmin()) {
            // Pas de filtre métier supplémentaire
        }
        // Utilisateurs avec plusieurs rôles (RH + Exécuteur IT, etc.) : combiner les conditions
        elseif ($user && $profil) {
            $hasMultipleRoles = ($user->isRh() ? 1 : 0) + ($user->isExecuteurIt() ? 1 : 0) + ($user->isControle() ? 1 : 0) > 1;
            
            if ($hasMultipleRoles) {
                // Utilisateur avec plusieurs rôles : combiner toutes les conditions avec OR
                $query->where(function($q) use ($user, $profil) {
                    // Condition RH : périmètre RH (filiales gérées), pas tout le département
                    if ($user->isRh()) {
                        $profilsNPlus1 = Profil::where('n_plus_1_id', $profil->id)->pluck('id')->toArray();
                        $profilsNPlus2 = Profil::where('n_plus_2_id', $profil->id)->pluck('id')->toArray();
                        $filialeScope = $this->habilitationAccess->managedFilialeIdsForHabilitation($user, $profil);

                        $q->where(function($subQ) use ($user, $profil, $profilsNPlus1, $profilsNPlus2, $filialeScope) {
                            $subQ->where('requester_profile_id', $profil->id)
                              ->orWhere('beneficiary_profile_id', $profil->id)
                              ->orWhere('validator_n1_id', $user->id)
                              ->orWhere('validator_n2_id', $user->id)
                              ->orWhere(function($subQ2) use ($profilsNPlus1) {
                                  if (!empty($profilsNPlus1)) {
                                      $subQ2->whereIn('requester_profile_id', $profilsNPlus1)
                                           ->where('status', 'pending_n1');
                                  }
                              })
                              ->orWhere(function($subQ2) use ($profilsNPlus2) {
                                  if (!empty($profilsNPlus2)) {
                                      $subQ2->whereIn('requester_profile_id', $profilsNPlus2)
                                           ->where('status', 'pending_n2');
                                  }
                              });
                            if ($filialeScope !== []) {
                                $subQ->orWhere(function($subQ2) use ($filialeScope) {
                                    $subQ2->whereHas('requester', function($r) use ($filialeScope) {
                                        $r->whereIn('filiale_id', $filialeScope)->whereNotNull('filiale_id');
                                    })->orWhereHas('beneficiary', function($b) use ($filialeScope) {
                                        $b->whereIn('filiale_id', $filialeScope)->whereNotNull('filiale_id');
                                    });
                                });
                            }
                        });
                    }

                    // Exécuteur IT : file ou dossiers assignés à l'utilisateur
                    if ($user->isExecuteurIt()) {
                        $q->orWhere(function($subQ) use ($user) {
                            $subQ->where('executor_it_id', $user->id)
                              ->orWhere(function($subQ2) {
                                  $subQ2->where('status', 'approved')->whereNull('executor_it_id');
                              });
                        });
                    }

                    // Contrôle : file de contrôle, plus les demandes de ses N-1 à valider comme N+1 ou N+2
                    if ($user->isControle()) {
                        $q->orWhere(function($subQ) use ($user, $profil) {
                            $subQ->where('status', 'pending_control')
                              ->orWhere('validator_control_id', $user->id);
                            $this->habilitationAccess->ajouterDemandesDesNMoinsUn($subQ, $profil);
                        });
                    }
                });
            } else {
                // Utilisateur avec un seul rôle : utiliser la logique existante
                // RH
                if ($user->isRh()) {
                    $profilsNPlus1 = Profil::where('n_plus_1_id', $profil->id)->pluck('id')->toArray();
                    $profilsNPlus2 = Profil::where('n_plus_2_id', $profil->id)->pluck('id')->toArray();
                    $filialeScopeRh = $this->habilitationAccess->managedFilialeIdsForHabilitation($user, $profil);

                    $query->where(function($q) use ($user, $profil, $profilsNPlus1, $profilsNPlus2, $filialeScopeRh) {
                        $q->where('requester_profile_id', $profil->id)
                          ->orWhere('beneficiary_profile_id', $profil->id)
                          ->orWhere('validator_n1_id', $user->id)
                          ->orWhere('validator_n2_id', $user->id)
                          ->orWhere(function($subQ) use ($profilsNPlus1) {
                              if (!empty($profilsNPlus1)) {
                                  $subQ->whereIn('requester_profile_id', $profilsNPlus1)
                                       ->where('status', 'pending_n1');
                              }
                          })
                          ->orWhere(function($subQ) use ($profilsNPlus2) {
                              if (!empty($profilsNPlus2)) {
                                  $subQ->whereIn('requester_profile_id', $profilsNPlus2)
                                       ->where('status', 'pending_n2');
                              }
                          });
                        if ($filialeScopeRh !== []) {
                            $q->orWhere(function($subQ) use ($filialeScopeRh) {
                                $subQ->whereHas('requester', function($r) use ($filialeScopeRh) {
                                    $r->whereIn('filiale_id', $filialeScopeRh)->whereNotNull('filiale_id');
                                })->orWhereHas('beneficiary', function($b) use ($filialeScopeRh) {
                                    $b->whereIn('filiale_id', $filialeScopeRh)->whereNotNull('filiale_id');
                                });
                            });
                        }
                    });
                }
                // Exécuteur IT
                elseif ($user->isExecuteurIt()) {
                    $query->where(function($q) use ($user) {
                        $q->where('executor_it_id', $user->id)
                          ->orWhere(function($q2) {
                              $q2->where('status', 'approved')->whereNull('executor_it_id');
                          });
                    });
                }
                // Contrôle
                elseif ($user->isControle()) {
                    $query->where(function($q) use ($user, $profil) {
                        $q->where('status', 'pending_control')
                          ->orWhere('validator_control_id', $user->id);
                        $this->habilitationAccess->ajouterDemandesDesNMoinsUn($q, $profil);
                    });
                }
                // Admin : périmètre filiale appliqué en fin de requête
                elseif ($user->isAdmin()) {
                    // Pas de filtre métier supplémentaire
                } else {
                    // Métier : un seul « rôle fonctionnel » mais profil présent (pas RH / IT / Contrôle)
                    $subordonnesIds = $profil->subordonnes()->pluck('id')->toArray();
                    $subordonnesIds[] = $profil->id;

                    $profilsNPlus1 = Profil::where('n_plus_1_id', $profil->id)->pluck('id')->toArray();
                    $profilsNPlus2 = Profil::where('n_plus_2_id', $profil->id)->pluck('id')->toArray();

                    $query->where(function($q) use ($user, $subordonnesIds, $profilsNPlus1, $profilsNPlus2) {
                        $q->whereIn('requester_profile_id', $subordonnesIds)
                          ->orWhereIn('beneficiary_profile_id', $subordonnesIds)
                          ->orWhere('validator_n1_id', $user->id)
                          ->orWhere('validator_n2_id', $user->id)
                          ->orWhere(function($subQ) use ($profilsNPlus1) {
                              $subQ->whereIn('requester_profile_id', $profilsNPlus1)
                                   ->where('status', 'pending_n1');
                          })
                          ->orWhere(function($subQ) use ($profilsNPlus2) {
                              $subQ->whereIn('requester_profile_id', $profilsNPlus2)
                                   ->where('status', 'pending_n2');
                          });
                    });
                }
            }
        }
        // Exécuteur IT sans fiche profil liée (rôle applicatif)
        elseif ($user && $user->isExecuteurIt()) {
            $query->where(function($q) use ($user) {
                $q->where('executor_it_id', $user->id)
                  ->orWhere(function($q2) {
                      $q2->where('status', 'approved')->whereNull('executor_it_id');
                  });
            });
        }
        // Contrôle sans profil lié
        elseif ($user && $user->isControle()) {
            $query->where(function($q) use ($user) {
                $q->where('status', 'pending_control')
                  ->orWhere('validator_control_id', $user->id);
            });
        }
        // Admin / RH sans filtre métier supplémentaire
        elseif ($user && ($user->isAdmin() || $user->isRh())) {
            // Périmètre filiale appliqué ci-dessous
        }
        else {
            $query->where('id', 0); // Aucune habilitation
        }

        // Appliquer le filtre de statut
        if ($filter === 'encours') {
            // Toutes les habilitations qui ne sont pas terminées ni rejetées
            $query->whereNotIn('status', ['completed', 'rejected']);
        } elseif ($filter === 'termine') {
            $query->where('status', 'completed');
        } elseif ($filter === 'rejete') {
            $query->where('status', 'rejected');
        }
        // Si filter === 'all', pas de filtre supplémentaire

        // Filtre par statut spécifique
        if ($request->has('status') && $request->status) {
            $query->where('status', $request->status);
        }

        // Filtre par type de demande
        if ($request->has('request_type') && $request->request_type) {
            $query->where('request_type', $request->request_type);
        }

        // Filtre par recherche (bénéficiaire ou demandeur)
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->whereHas('beneficiary', function($subQ) use ($search) {
                    $subQ->where('nom', 'like', "%{$search}%")
                         ->orWhere('prenom', 'like', "%{$search}%");
                })
                ->orWhereHas('requester', function($subQ) use ($search) {
                    $subQ->where('nom', 'like', "%{$search}%")
                         ->orWhere('prenom', 'like', "%{$search}%");
                });
            });
        }

        if ($user && ! $user->isSuperAdmin()) {
            $user->applyHabilitationFilialeScope($query);
        }

        $habilitations = $query->orderBy('created_at', 'desc')->paginate($request->get('per_page', 15));

        // Log pour débogage
        $items = $habilitations->items();
        $firstItem = !empty($items) ? $items[0] : null;
        \Log::info('HabilitationController@index - Résultats', [
            'user_id' => $user?->id,
            'user_email' => $user?->email,
            'profil_id' => $profil?->id,
            'filter' => $filter,
            'habilitations_total' => $habilitations->total(),
            'habilitations_count' => $habilitations->count(),
            'habilitations_data_count' => count($items),
            'first_habilitation' => $firstItem ? [
                'id' => $firstItem->id,
                'status' => $firstItem->status,
                'requester_id' => $firstItem->requester_profile_id,
                'beneficiary_id' => $firstItem->beneficiary_profile_id,
                'has_requester' => $firstItem->relationLoaded('requester'),
                'has_beneficiary' => $firstItem->relationLoaded('beneficiary'),
            ] : null,
        ]);

        // Membres proposés pour le dialogue « Créer une habilitation » (département ou filiale pour RH)
        $subordonnes = ($user && $profil && $this->habilitationAccess->peutCreerDemande($user, $profil))
            ? $this->habilitationAccess->profilsBeneficiaires($user, $profil)
            : collect([]);

        $hasStaffForBeneficiaryDialog = $subordonnes->isNotEmpty();

        return Inertia::render('habilitations/Index', [
            'habilitations' => $habilitations,
            'filter' => $filter,
            'subordonnes' => $subordonnes,
            'hasDepartement' => $profil && $this->habilitationAccess->peutCreerDemande($user, $profil),
            'hasStaffForBeneficiaryDialog' => $hasStaffForBeneficiaryDialog,
        ]);
    }

    /**
     * API: Récupérer les membres du département pour le dialog
     */
    public function getSubordonnes()
    {
        $user = Auth::user();
        
        // Vérifier que l'utilisateur a un profil
        if (!$user || !$user->profil) {
            return response()->json(['error' => 'Vous devez avoir un profil pour créer des demandes d\'habilitation.'], 403);
        }
        
        $profil = $user->profil;
        
        if (! $this->habilitationAccess->peutCreerDemande($user, $profil)) {
            return response()->json(['error' => 'Aucun département associé trouvé.'], 404);
        }

        return response()->json([
            'subordonnes' => $this->habilitationAccess->profilsBeneficiaires($user, $profil),
        ]);
    }

    /**
     * Sélection du bénéficiaire - Première étape pour tous les membres du département
     */
    public function selectBeneficiary()
    {
        $user = Auth::user();
        
        // Vérifier que l'utilisateur a un profil
        if (!$user || !$user->profil) {
            return redirect()->route('habilitations.index')
                ->with('error', 'Vous devez avoir un profil pour créer des demandes d\'habilitation.');
        }
        
        $profil = $user->profil;

        if (! $this->habilitationAccess->peutCreerDemande($user, $profil)) {
            return redirect()->route('habilitations.index')
                ->with('error', 'Aucun département associé trouvé.');
        }

        return Inertia::render('habilitations/SelectBeneficiary', [
            'subordonnes' => $this->habilitationAccess->profilsBeneficiaires($user, $profil),
            'demandeur' => $profil,
        ]);
    }

    /**
     * Étape 1: Informations de base - Formulaire de création de demande
     */
    public function create(Request $request)
    {
        $user = Auth::user();
        
        // Vérifier que l'utilisateur a un profil avec un département
        if (!$user || !$user->profil) {
            return redirect()->route('habilitations.index')
                ->with('error', 'Vous devez avoir un profil pour créer des demandes d\'habilitation.');
        }
        
        $profil = $user->profil;

        if (! $this->habilitationAccess->peutCreerDemande($user, $profil)) {
            $message = (($user->isAdmin() && ! $user->isSuperAdmin()) || $user->isRh())
                ? 'Aucune filiale n\'est associée à votre compte pour créer une demande d\'habilitation.'
                : 'Aucun département associé trouvé.';

            return redirect()->route('habilitations.index')->with('error', $message);
        }
        
        // Récupérer le bénéficiaire si fourni en paramètre
        $beneficiaryId = $request->query('beneficiary_id');
        
        // Si aucun bénéficiaire n'est fourni, rediriger vers la page de sélection
        if (!$beneficiaryId) {
            return redirect()->route('habilitations.select-beneficiary');
        }
        
        $beneficiary = Profil::find($beneficiaryId);
        if (!$beneficiary || !$this->habilitationAccess->requesterCanSelectBeneficiary($user, $profil, $beneficiary)) {
            return redirect()->route('habilitations.select-beneficiary')
                ->with('error', 'Le bénéficiaire sélectionné n\'est pas valide.');
        }
        
        // Récupérer les filiales actives
        $filiales = Filiale::where('actif', true)
            ->orderBy('nom')
            ->get(['id', 'nom']);
        
        // Récupérer les applications
        $applications = $this->getApplicationsList();
        
        // Debug: vérifier que les applications sont bien récupérées
        \Log::info('HabilitationController::create - Applications récupérées', [
            'count' => count($applications),
            'applications' => $applications,
            'user_id' => $user->id,
        ]);
        
        return Inertia::render('habilitations/Create', [
            'demandeur' => $profil,
            'beneficiaire' => $beneficiary,
            'applications' => $applications,
            'filiales' => $filiales,
        ]);
    }

    /**
     * Étape 1: Informations de base - Sauvegarde de la demande
     */
    public function store(Request $request)
    {
        // Debug: vérifier l'utilisateur authentifié
        $user = Auth::user();
        \Log::info('Store habilitation - User check', [
            'user_id' => $user?->id,
            'user_email' => $user?->email,
            'is_admin' => $user?->isAdmin(),
            'has_profil' => $user?->profil !== null,
        ]);
        
        // Normaliser les applications - gérer plusieurs formats possibles
        $applications = $request->input('applications');
        
        // Si applications est null ou vide, essayer plusieurs méthodes de récupération
        if (empty($applications) || !is_array($applications)) {
            $applications = [];
            
            // Méthode 1: Essayer applications_json (chaîne JSON)
            $applicationsJson = $request->input('applications_json');
            if ($applicationsJson) {
                $decoded = json_decode($applicationsJson, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    $applications = $decoded;
                }
            }
            
            // Méthode 2: Reconstruire depuis applications[0], applications[1], etc.
            if (empty($applications)) {
                $allInputs = $request->all();
                foreach ($allInputs as $key => $value) {
                    if (preg_match('/^applications\[(\d+)\]$/', $key, $matches)) {
                        $index = (int)$matches[1];
                        $applications[$index] = $value;
                    }
                }
                // Réindexer le tableau
                if (!empty($applications)) {
                    ksort($applications);
                    $applications = array_values($applications);
                }
            }
        }
        
        // Debug: vérifier les données reçues
        \Log::info('Données reçues pour création habilitation', [
            'applications_input' => $request->input('applications'),
            'applications_json' => $request->input('applications_json'),
            'applications_normalized' => $applications,
            'applications_count' => count($applications),
            'all_inputs_keys' => array_keys($request->all()),
            'request_method' => $request->method(),
            'content_type' => $request->header('Content-Type'),
            'all_data' => $request->except(['_token', '_method']),
            'raw_input' => $request->all(),
        ]);

        // Remplacer temporairement applications dans la requête pour la validation
        $request->merge(['applications' => $applications]);

        $validated = \App\Support\FormRequestResolver::validated($request, \App\Http\Requests\Habilitations\StoreHabilitationRequest::class);

        // Validation personnalisée pour les champs Messagerie
        $hasMessagerie = in_array('Messagerie', $applications) || in_array('Outlook', $applications);
        if ($hasMessagerie) {
            \App\Support\FormRequestResolver::validated($request, \App\Http\Requests\Habilitations\StoreHabilitationMessagerieRequest::class);
        }

        $requesterProfil = Profil::find($validated['requester_profile_id']);
        $beneficiaryProfil = Profil::find($validated['beneficiary_profile_id']);
        if (!$requesterProfil || !$beneficiaryProfil) {
            return back()->withErrors(['error' => 'Profil demandeur ou bénéficiaire introuvable.'])->withInput();
        }
        if (!$user->profil) {
            abort(403);
        }
        if (!$user->isSuperAdmin() && (int) $requesterProfil->id !== (int) $user->profil->id) {
            abort(403, 'Le demandeur doit correspondre à votre profil.');
        }
        if (!$this->habilitationAccess->requesterCanSelectBeneficiary($user, $requesterProfil, $beneficiaryProfil)) {
            abort(403, 'Ce bénéficiaire n\'est pas dans votre périmètre.');
        }

        // S'assurer que applications est un tableau même si NULL
        $data = $validated;
        if (!isset($data['applications']) || !is_array($data['applications']) || empty($data['applications'])) {
            $data['applications'] = $applications;
        }
        
        $habilitation = Habilitation::create([
            ...$data,
            'status' => 'draft',
        ]);

        return redirect()->route('habilitations.etape2', $habilitation->id)
            ->with('success', 'Étape 1 : Informations de base complétée. Veuillez maintenant définir les droits et habilitations.');
    }

    /**
     * Étape 2: Définition des droits et habilitations - Formulaire N+1
     */
    public function etape2(Habilitation $habilitation)
    {
        $this->habilitationAccess->autoriserConsultationHabilitation($habilitation);
        $this->habilitationAccess->autoriserEditionEtape2($habilitation, false);

        $habilitation->load([
            'requester:id,nom,prenom,matricule',
            'beneficiary:id,nom,prenom,matricule',
        ]);

        // À l'étape 2, on n'affiche que les applications déjà sélectionnées à l'étape 1
        // Plus besoin d'envoyer toutes les applications disponibles
        return Inertia::render('habilitations/Etape2', [
            'habilitation' => $habilitation,
        ]);
    }

    /**
     * Étape 2: Définition des droits et habilitations - Sauvegarde
     */
    public function updateEtape2(Request $request, Habilitation $habilitation)
    {
        $this->habilitationAccess->autoriserConsultationHabilitation($habilitation);
        $this->habilitationAccess->autoriserEditionEtape2($habilitation, true);

        // Normaliser les applications - gérer plusieurs formats possibles
        $applications = $request->input('applications');
        
        // Si applications est null ou vide, essayer plusieurs méthodes de récupération
        if (empty($applications) || !is_array($applications)) {
            $applications = [];
            
            // Méthode 1: Essayer applications_json (chaîne JSON)
            $applicationsJson = $request->input('applications_json');
            if ($applicationsJson) {
                $decoded = json_decode($applicationsJson, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    $applications = $decoded;
                }
            }
            
            // Méthode 2: Reconstruire depuis applications[0], applications[1], etc.
            if (empty($applications)) {
                $allInputs = $request->all();
                foreach ($allInputs as $key => $value) {
                    if (preg_match('/^applications\[(\d+)\]$/', $key, $matches)) {
                        $index = (int)$matches[1];
                        $applications[$index] = $value;
                    }
                }
                // Réindexer le tableau
                if (!empty($applications)) {
                    ksort($applications);
                    $applications = array_values($applications);
                }
            }
        }
        
        // Remplacer temporairement applications dans la requête pour la validation
        $request->merge(['applications' => $applications]);
        
        $validated = \App\Support\FormRequestResolver::validated($request, \App\Http\Requests\Habilitations\UpdateHabilitationEtape2Request::class);

        // S'assurer que applications est un tableau même si NULL
        $data = $validated;
        if (!isset($data['applications']) || !is_array($data['applications']) || empty($data['applications'])) {
            $data['applications'] = $applications;
        }

        $habilitation->update([
            'requested_profile' => $data['requested_profile'],
            'profile_type' => $data['profile_type'],
            'specific_profile' => $data['specific_profile'] ?? null,
            'applications' => $data['applications'],
            'other_application' => $data['other_application'] ?? null,
            'comment_n1' => $data['comment_n1'] ?? null,
            'status' => 'pending_n1',
        ]);

        // Notification au demandeur : confirmation d'enregistrement (après avoir tout terminé = étape 1 + étape 2)
        HabilitationNotificationService::notifyConfirmationCreation($habilitation);
        HabilitationNotificationService::notifyAttenteValidationN1($habilitation);

        // Redirection vers la page de détails (Show) pour afficher le résumé
        // La demande est maintenant en attente de validation N+1
        return redirect()->route('habilitations.index')
            ->with('success', 'Étape 2 : Définition des droits et habilitations complétée. La demande est en attente de validation N+1.');
    }

    /**
     * Étape 3: Validation N+1 - Formulaire
     */
    public function etape3(Habilitation $habilitation)
    {
        $this->habilitationAccess->autoriserConsultationHabilitation($habilitation);
        $user = Auth::user();
        $profil = $user?->profilCollaborateurAssocie()->profil;
        
        // Admin peut accéder à toutes les étapes
        if (!$user || !$user->isAdmin()) {
            if ($habilitation->status !== 'pending_n1') {
                return redirect()->route('habilitations.show', $habilitation->id)
                    ->with('error', 'Cette étape n\'est pas accessible actuellement.');
            }
            
            if (! $this->habilitationAccess->estNPlus1DeLaDemande($habilitation, $profil)) {
                return redirect()->route('habilitations.show', $habilitation->id)
                    ->with('error', 'Vous n\'êtes pas autorisé à valider cette demande. Seul le N+1 du demandeur ou du bénéficiaire peut valider.');
            }
        }

        $habilitation->load(['requester', 'requester.nPlus1', 'beneficiary']);

        return Inertia::render('habilitations/Etape3', [
            'habilitation' => $habilitation,
            'validatorSignature' => $this->validatorProfilSignature($profil),
        ]);
    }

    /**
     * Étape 3: Validation N+1 - Validation ou rejet
     */
    public function validerEtape3(Request $request, Habilitation $habilitation)
    {
        $user = Auth::user();
        $profil = $user?->profilCollaborateurAssocie()->profil;
        
        // Charger le bénéficiaire avec ses relations
        $habilitation->load('beneficiary');
        
        // Vérifier le statut de l'habilitation
        if ($habilitation->status !== 'pending_n1') {
            return redirect()->route('habilitations.show', $habilitation->id)
                ->with('error', 'Cette demande n\'est plus en attente de validation N+1.');
        }
        
        // Vérifier que l'utilisateur est le N+1 du demandeur ou du bénéficiaire (sauf admin)
        if (!$user || !$user->isAdmin()) {
            if (! $this->habilitationAccess->estNPlus1DeLaDemande($habilitation, $profil)) {
                return redirect()->route('habilitations.show', $habilitation->id)
                    ->with('error', 'Vous n\'êtes pas autorisé à valider cette demande. Seul le N+1 du demandeur ou du bénéficiaire peut valider.');
            }
        }
        
        $validated = \App\Support\FormRequestResolver::validated($request, \App\Http\Requests\Habilitations\ValidateHabilitationN1Request::class);

        $signatureN1 = $this->requireHabilitationSignature($request, $profil, 'signature_n1');

        if ($validated['action'] === 'approuver') {
            $habilitation->update([
                'validator_n1_id' => Auth::id() ?? null,
                'validated_n1_at' => now(),
                'comment_n1' => $validated['comment_n1'] ?? null,
                'signature_n1' => $signatureN1,
                'status' => 'pending_n2',
            ]);

            HabilitationNotificationService::notifyAttenteValidationN2($habilitation);

            return redirect()->route('habilitations.show', $habilitation->id)
                ->with('success', 'Étape 3 : Validation N+1 complétée. La demande est en attente de validation N+2.');
        } else {
            $habilitation->update([
                'validator_n1_id' => Auth::id() ?? null,
                'validated_n1_at' => now(),
                'comment_n1' => $validated['comment_n1'] ?? null,
                'signature_n1' => $signatureN1,
                'status' => 'rejected',
            ]);

            HabilitationNotificationService::notifyRejetee($habilitation, (string) ($habilitation->comment_n1 ?? ''));

            return redirect()->route('habilitations.show', $habilitation->id)
                ->with('error', 'Étape 3 : La demande a été rejetée par N+1.');
        }
    }

    /**
     * Étape 4: Validation N+2 - Formulaire
     */
    public function etape4(Habilitation $habilitation)
    {
        $this->habilitationAccess->autoriserConsultationHabilitation($habilitation);
        $user = Auth::user();
        $profil = $user?->profilCollaborateurAssocie()->profil;
        
        // Admin peut accéder à toutes les étapes
        if (!$user || !$user->isAdmin()) {
            if ($habilitation->status !== 'pending_n2') {
                return redirect()->route('habilitations.show', $habilitation->id)
                    ->with('error', 'Cette étape n\'est pas accessible actuellement.');
            }
            
            if (! $this->habilitationAccess->estNPlus2DeLaDemande($habilitation, $profil)) {
                return redirect()->route('habilitations.show', $habilitation->id)
                    ->with('error', 'Vous n\'êtes pas autorisé à valider cette demande. Seul le N+2 du demandeur ou du bénéficiaire peut valider.');
            }
        }

        $habilitation->load(['requester', 'requester.nPlus2', 'beneficiary', 'validatorN1']);

        return Inertia::render('habilitations/Etape4', [
            'habilitation' => $habilitation,
            'validatorSignature' => $this->validatorProfilSignature($profil),
        ]);
    }

    /**
     * Étape 4: Validation N+2 - Validation ou rejet
     */
    public function validerEtape4(Request $request, Habilitation $habilitation)
    {
        $user = Auth::user();
        $profil = $user?->profilCollaborateurAssocie()->profil;
        
        // Charger le demandeur avec ses relations
        $habilitation->load('requester');
        
        // Vérifier que l'utilisateur est le N+2 du demandeur ou du bénéficiaire (sauf admin)
        if (!$user || !$user->isAdmin()) {
            if (! $this->habilitationAccess->estNPlus2DeLaDemande($habilitation, $profil)) {
                return redirect()->route('habilitations.show', $habilitation->id)
                    ->with('error', 'Vous n\'êtes pas autorisé à valider cette demande. Seul le N+2 du demandeur ou du bénéficiaire peut valider.');
            }
        }
        
        $validated = \App\Support\FormRequestResolver::validated($request, \App\Http\Requests\Habilitations\ValidateHabilitationN2Request::class);

        $signatureN2 = $this->requireHabilitationSignature($request, $profil, 'signature_n2');

        if ($validated['action'] === 'approuver') {
            $habilitation->update([
                'validator_n2_id' => Auth::id() ?? null,
                'validated_n2_at' => now(),
                'comment_n2' => $validated['comment_n2'] ?? null,
                'signature_n2' => $signatureN2,
                'status' => 'pending_control',
            ]);

            $roleControle = Role::where('slug', 'controle')->first();
            $emailsControle = [];
            if ($roleControle) {
                $emailsControle = array_merge(
                    $roleControle->users()->pluck('email')->filter()->toArray(),
                    $roleControle->profils()->pluck('profiles.email')->filter()->toArray()
                );
            }
            HabilitationNotificationService::notifyAttenteControle($habilitation, $emailsControle);

            return redirect()->route('habilitations.show', $habilitation->id)
                ->with('success', 'Étape 4 : Validation N+2 complétée. La demande est en attente de validation du Contrôle Permanent.');
        } else {
            $habilitation->update([
                'validator_n2_id' => Auth::id() ?? null,
                'validated_n2_at' => now(),
                'comment_n2' => $validated['comment_n2'] ?? null,
                'signature_n2' => $signatureN2,
                'status' => 'rejected',
            ]);

            HabilitationNotificationService::notifyRejetee($habilitation, (string) ($habilitation->comment_n2 ?? ''));

            return redirect()->route('habilitations.show', $habilitation->id)
                ->with('error', 'Étape 4 : La demande a été rejetée par N+2.');
        }
    }

    /**
     * Étape 5: Validation Contrôle Permanent - Formulaire
     */
    public function etape5(Habilitation $habilitation)
    {
        $this->habilitationAccess->autoriserConsultationHabilitation($habilitation);
        $user = Auth::user();
        
        // Admin peut accéder à toutes les étapes
        if (!$user || !$user->isAdmin()) {
            if ($habilitation->status !== 'pending_control') {
                return redirect()->route('habilitations.show', $habilitation->id)
                    ->with('error', 'Cette étape n\'est pas accessible actuellement.');
            }
            
            // Vérifier que l'utilisateur a le rôle Contrôle
            if (!$user->isControle()) {
                return redirect()->route('habilitations.show', $habilitation->id)
                    ->with('error', 'Vous n\'êtes pas autorisé à valider cette demande. Seul le Contrôle Permanent peut valider.');
            }
        }

        $habilitation->load([
            'requester',
            'beneficiary',
            'validatorN1',
            'validatorN2'
        ]);

        // Vérifier que le N+1 a validé
        if (!$habilitation->validator_n1_id || !$habilitation->validated_n1_at) {
            return redirect()->route('habilitations.show', $habilitation->id)
                ->with('error', 'Le contrôle permanent ne peut pas valider tant que le N+1 n\'a pas validé la demande.');
        }

        // Vérifier que le N+2 a validé
        if (!$habilitation->validator_n2_id || !$habilitation->validated_n2_at) {
            return redirect()->route('habilitations.show', $habilitation->id)
                ->with('error', 'Le contrôle permanent ne peut pas valider tant que le N+2 n\'a pas validé la demande.');
        }

        $profil = $user?->profilCollaborateurAssocie()->profil;

        return Inertia::render('habilitations/Etape5', [
            'habilitation' => $habilitation,
            'validatorSignature' => $this->validatorProfilSignature($profil),
        ]);
    }

    /**
     * Étape 5: Validation Contrôle Permanent - Validation ou rejet
     */
    public function validerEtape5(Request $request, Habilitation $habilitation)
    {
        $user = Auth::user();
        $profil = $user?->profilCollaborateurAssocie()->profil;
        
        // Vérifier que l'utilisateur a le rôle Contrôle (sauf admin)
        if (!$user || !$user->isAdmin()) {
            if (!$user->isControle()) {
                return redirect()->route('habilitations.show', $habilitation->id)
                    ->with('error', 'Vous n\'êtes pas autorisé à valider cette demande.');
            }
        }

        // Vérifier le statut
        if ($habilitation->status !== 'pending_control') {
            return redirect()->route('habilitations.show', $habilitation->id)
                ->with('error', 'Cette demande n\'est plus en attente de validation du contrôle permanent.');
        }

        // Vérifier que le N+1 a validé
        if (!$habilitation->validator_n1_id || !$habilitation->validated_n1_at) {
            return redirect()->route('habilitations.show', $habilitation->id)
                ->with('error', 'Le contrôle permanent ne peut pas valider tant que le N+1 n\'a pas validé la demande.');
        }

        // Vérifier que le N+2 a validé
        if (!$habilitation->validator_n2_id || !$habilitation->validated_n2_at) {
            return redirect()->route('habilitations.show', $habilitation->id)
                ->with('error', 'Le contrôle permanent ne peut pas valider tant que le N+2 n\'a pas validé la demande.');
        }
        
        $validated = \App\Support\FormRequestResolver::validated($request, \App\Http\Requests\Habilitations\ValidateHabilitationControlRequest::class);

        $signatureControl = $this->requireHabilitationSignature($request, $profil, 'signature_control');

        if ($validated['action'] === 'approuver') {
            $habilitation->update([
                'validator_control_id' => Auth::id() ?? null,
                'validated_control_at' => now(),
                'comment_control' => $validated['comment_control'] ?? null,
                'signature_control' => $signatureControl,
                'status' => 'approved',
            ]);

            HabilitationNotificationService::notifyApprouvee($habilitation);

            return redirect()->route('habilitations.show', $habilitation->id)
                ->with('success', 'Étape 5 : Validation Contrôle Permanent complétée. La demande est prête pour l\'exécution IT.');
        } else {
            $habilitation->update([
                'validator_control_id' => Auth::id() ?? null,
                'validated_control_at' => now(),
                'comment_control' => $validated['comment_control'] ?? null,
                'signature_control' => $signatureControl,
                'status' => 'rejected',
            ]);

            HabilitationNotificationService::notifyRejetee($habilitation, (string) ($habilitation->comment_control ?? ''));

            return redirect()->route('habilitations.show', $habilitation->id)
                ->with('error', 'Étape 5 : La demande a été rejetée par le Contrôle Permanent.');
        }
    }

    /**
     * Étape 6: Exécution IT - Formulaire
     */
    public function etape6(Habilitation $habilitation)
    {
        $this->habilitationAccess->autoriserConsultationHabilitation($habilitation);
        $user = Auth::user();
        // Admin et exécuteur IT peuvent accéder à cette étape
        if (!$user || (!$user->isAdmin() && !$user->isExecuteurIt())) {
            if ($habilitation->status !== 'approved' && $habilitation->status !== 'in_progress') {
                return redirect()->route('habilitations.show', $habilitation->id)
                    ->with('error', 'Cette étape n\'est pas accessible actuellement.');
            }
        }

        $habilitation->load([
            'requester',
            'beneficiary',
            'validatorN1',
            'validatorN2',
            'validatorControl'
        ]);

        return Inertia::render('habilitations/Etape6', [
            'habilitation' => $habilitation,
        ]);
    }

    /**
     * Espace IT - Liste des habilitations pour l'exécuteur IT
     */
    public function espaceIt(Request $request)
    {
        $user = Auth::user();
        
        // Vérifier que l'utilisateur est exécuteur IT ou admin
        if (!$user || (!$user->isAdmin() && !$user->isExecuteurIt())) {
            return redirect()->route('habilitations.index')
                ->with('error', 'Vous n\'êtes pas autorisé à accéder à cet espace.');
        }

        $filter = $request->query('filter', 'approuvees'); // approuvees, en_cours, terminees

        $query = Habilitation::with([
            'requester',
            'beneficiary',
            'validatorN1',
            'validatorN2',
            'validatorControl',
            'executorIt'
        ]);

        // Tous les IT / admin voient toutes les demandes à ce niveau (pas seulement celles qu'ils ont traitées)
        if ($filter === 'approuvees') {
            $query->where('status', 'approved');
        } elseif ($filter === 'en_cours') {
            $query->where('status', 'in_progress');
        } elseif ($filter === 'terminees') {
            $query->where('status', 'completed');
        }

        // Filtre par recherche
        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->whereHas('beneficiary', function($subQ) use ($search) {
                    $subQ->where('nom', 'like', "%{$search}%")
                         ->orWhere('prenom', 'like', "%{$search}%");
                })
                ->orWhereHas('requester', function($subQ) use ($search) {
                    $subQ->where('nom', 'like', "%{$search}%")
                         ->orWhere('prenom', 'like', "%{$search}%");
                });
            });
        }

        $habilitations = $query->orderBy('created_at', 'desc')
            ->paginate($request->get('per_page', 10));

        $stats = [
            'approuvees' => Habilitation::where('status', 'approved')->count(),
            'en_cours' => Habilitation::where('status', 'in_progress')->count(),
            'terminees' => Habilitation::where('status', 'completed')->count(),
        ];

        return Inertia::render('habilitations/EspaceIt', [
            'habilitations' => $habilitations,
            'filter' => $filter,
            'stats' => $stats,
        ]);
    }

    /**
     * Prendre en charge une habilitation (changer le statut de 'approved' à 'in_progress')
     */
    public function prendreEnCharge(Habilitation $habilitation)
    {
        $user = Auth::user();
        
        // Vérifier que l'utilisateur est admin ou exécuteur IT
        if (!$user || (!$user->isAdmin() && !$user->isExecuteurIt())) {
            return redirect()->route('habilitations.index')
                ->with('error', 'Vous n\'êtes pas autorisé à prendre en charge cette demande.');
        }

        // Vérifier que l'habilitation est approuvée
        if ($habilitation->status !== 'approved') {
            return redirect()->route('habilitations.show', $habilitation->id)
                ->with('error', 'Cette demande n\'est pas prête pour être prise en charge.');
        }

        $habilitation->update([
            'status' => 'in_progress',
            'executor_it_id' => Auth::id(),
        ]);

        HabilitationNotificationService::notifyPriseEnCharge($habilitation, $user->name);

        // Rediriger vers l'espace IT si l'utilisateur est exécuteur IT, sinon vers la page de détails
        if ($user->isExecuteurIt() && !$user->isAdmin()) {
            return redirect()->route('habilitations.espace-it', ['filter' => 'en_cours'])
                ->with('success', 'Habilitation prise en charge. Vous pouvez maintenant procéder à l\'exécution.');
        }

        return redirect()->route('habilitations.show', $habilitation->id)
            ->with('success', 'Habilitation prise en charge. Vous pouvez maintenant procéder à l\'exécution.');
    }

    /**
     * Étape 6: Exécution IT - Exécution et notification
     */
    public function executerEtape6(Request $request, Habilitation $habilitation)
    {
        $user = Auth::user();
        
        // Vérifier que l'utilisateur est admin ou exécuteur IT
        if (!$user || (!$user->isAdmin() && !$user->isExecuteurIt())) {
            return redirect()->route('habilitations.show', $habilitation->id)
                ->with('error', 'Vous n\'êtes pas autorisé à exécuter cette demande.');
        }

        // Vérifier que l'habilitation est approuvée
        if ($habilitation->status !== 'approved' && $habilitation->status !== 'in_progress') {
            return redirect()->route('habilitations.show', $habilitation->id)
                ->with('error', 'Cette demande n\'est pas prête pour l\'exécution.');
        }

        $validated = \App\Support\FormRequestResolver::validated($request, \App\Http\Requests\Habilitations\ExecuteHabilitationItRequest::class);

        $habilitation->update([
            'executor_it_id' => Auth::id() ?? null,
            'executed_it_at' => now(),
            'comment_it' => $validated['comment_it'] ?? null,
            'notify_requester' => $validated['notify_requester'] ?? false,
            'notify_n1' => $validated['notify_n1'] ?? false,
            'status' => 'completed',
        ]);

        $executorName = $user?->name ?? User::find(Auth::id())?->name ?? 'IT';
        HabilitationNotificationService::notifyTerminee(
            $habilitation,
            $executorName,
            (bool) ($validated['notify_requester'] ?? false),
            (bool) ($validated['notify_n1'] ?? false)
        );

        return redirect()->route('habilitations.show', $habilitation->id)
            ->with('success', 'Étape 6 : Exécution IT terminée. Les notifications ont été envoyées.');
    }

    /**
     * Affiche les détails d'une demande d'habilitation
     */
    /**
     * L'édition générique n'existe pas : le workflow passe par les étapes.
     */
    public function edit(Habilitation $habilitation)
    {
        $this->habilitationAccess->autoriserConsultationHabilitation($habilitation);

        if ($habilitation->status === 'draft') {
            return redirect()->route('habilitations.etape2', $habilitation);
        }

        return redirect()->route('habilitations.show', $habilitation);
    }

    public function show(Habilitation $habilitation)
    {
        $this->habilitationAccess->autoriserConsultationHabilitation($habilitation);

        $habilitation->load([
            'requester:id,nom,prenom,matricule,n_plus_1_id,n_plus_2_id,filiale_id',
            'beneficiary:id,nom,prenom,matricule,n_plus_1_id,n_plus_2_id,filiale_id',
            'validatorN1:id,name',
            'validatorControl:id,name',
            'validatorN2:id,name',
            'executorIt:id,name',
        ]);

        return Inertia::render('habilitations/Show', [
            'habilitation' => $habilitation,
        ]);
    }

    /**
     * Supprimer une demande d'habilitation (admin uniquement)
     */
    public function destroy(Habilitation $habilitation)
    {
        $user = Auth::user();
        
        // Seul l'admin peut supprimer une demande
        if (!$user || !$user->isAdmin()) {
            return redirect()->route('habilitations.show', $habilitation->id)
                ->with('error', 'Vous n\'êtes pas autorisé à supprimer cette demande.');
        }

        $habilitationId = $habilitation->id;
        $habilitation->delete();

        return redirect()->route('habilitations.index')
            ->with('success', 'La demande d\'habilitation #' . $habilitationId . ' a été supprimée avec succès.');
    }

    /**
     * Liste des applications disponibles depuis la base de données
     */
    private function getApplicationsList(): array
    {
        $applications = Application::actives()
            ->ordered()
            ->pluck('nom')
            ->toArray();
        
        // Debug: logger pour vérifier
        \Log::info('Applications listées', ['count' => count($applications), 'applications' => $applications]);
        
        return $applications;
    }

    /**
     * Télécharger le document PDF de l'habilitation
     */
    public function downloadPdf(Habilitation $habilitation)
    {
        $this->habilitationAccess->autoriserConsultationHabilitation($habilitation);

        // Vérifier que le contrôle a validé
        if (!$habilitation->validator_control_id || !$habilitation->validated_control_at) {
            return redirect()->route('habilitations.show', $habilitation->id)
                ->with('error', 'Le document ne peut être téléchargé qu\'après validation du contrôle permanent.');
        }

        $habilitation->load([
            'requester',
            'beneficiary.nPlus1',
            'beneficiary.nPlus2',
            'validatorN1',
            'validatorControl',
            'validatorN2',
            'executorIt'
        ]);

        // Générer le HTML pour le PDF
        $html = view('habilitations.pdf', [
            'habilitation' => $habilitation
        ])->render();

        // Créer le PDF
        $dompdf = new \Dompdf\Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();

        $filename = 'habilitation_' . $habilitation->id . '_' . date('Y-m-d') . '.pdf';

        return $dompdf->stream($filename);
    }


}
