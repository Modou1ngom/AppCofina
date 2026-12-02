<?php

namespace App\Http\Controllers;

use App\Exports\ProfilsExport;
use App\Exports\ProfilsModeleExport;
use App\Exports\RevueAccesExport;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use App\Models\Agence;
use App\Models\Departement;
use App\Models\Direction;
use App\Models\Filiale;
use App\Models\Profil;
use App\Models\ProfilDocument;
use App\Models\ProfilEvaluation;
use App\Models\ProfilFormation;
use App\Models\ProfilRemuneration;
use App\Models\User;
use App\Support\StaffDossierEtapes;
use App\Support\TableauBordRh;
use App\Services\ProfilBulkImportService;
use App\Services\ProfilMouvementService;
use App\Services\ProfilPointageService;
use App\Services\ProfilSignatureService;
use App\Services\ProfilUserProvisioningService;
use App\Support\ProfilExcelImport;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;

class ProfilController extends Controller
{
    /**
     * Applique le filtrage par filiale selon le rôle de l'utilisateur
     */
    private function applyFilialeFilter($query, $user)
    {
        if ($user) {
            $user->applyProfilVisibilityScope($query);
            } else {
            $query->whereRaw('0 = 1');
        }

        return $query;
    }

    /**
     * Applique le filtrage des agences par filiale selon le rôle de l'utilisateur
     */
    private function filterAgencesByFiliale($user)
    {
        $query = Agence::where('actif', true);

        if ($user) {
            $user->applyFilialeScopeToQuery($query);
            } else {
            $query->whereRaw('0 = 1');
        }

        return $query;
    }

    private function departementsActifs()
    {
        return Departement::query()
            ->where('actif', true)
            ->with('responsable:id,nom,prenom,matricule')
            ->orderBy('nom')
            ->get(['id', 'nom', 'direction', 'responsable_departement_id']);
    }

    /**
     * @return list<string>
     */
    private function directionsConnues(): array
    {
        $depuisDepartements = Departement::query()
            ->whereNotNull('direction')
            ->where('direction', '!=', '')
            ->distinct()
            ->pluck('direction');
        $depuisProfils = Profil::query()
            ->whereNotNull('direction')
            ->where('direction', '!=', '')
            ->distinct()
            ->pluck('direction');

        $depuisMenu = Direction::query()
            ->where('actif', true)
            ->orderBy('nom')
            ->pluck('nom');

        return $depuisMenu
            ->merge($depuisDepartements)
            ->merge($depuisProfils)
            ->map(fn ($direction) => trim((string) $direction))
            ->filter()
            ->unique(fn (string $direction) => mb_strtolower($direction))
            ->sort(fn (string $a, string $b) => strcasecmp($a, $b))
            ->values()
            ->all();
    }

    /**
     * Vérifie si l'utilisateur peut accéder à un profil donné
     */
    private function canAccessProfil(Profil $profil, $user)
    {
        return $user && $user->canAccessProfil($profil);
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $perPage = (int) $request->get('per_page', 5);

        $profils = $this->filteredProfilsQuery($request)->paginate($perPage);

        // Récupérer les données pour les filtres
        $departements = Departement::where('actif', true)->orderBy('nom')->get(['id', 'nom']);
        $agencesQuery = $this->filterAgencesByFiliale($user);
        $agences = $agencesQuery->orderBy('nom')->get(['id', 'nom']);

        return Inertia::render('profils/Index', [
            'profils' => $profils,
            'departements' => $departements,
            'agences' => $agences,
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $user = Auth::user();
        $profilsQuery = Profil::query();
        $profilsQuery = $this->applyFilialeFilter($profilsQuery, $user);
        $profils = $profilsQuery->orderBy('nom')->get(['id', 'nom', 'prenom', 'matricule']);
        $departements = $this->departementsActifs();
        $agencesQuery = $this->filterAgencesByFiliale($user);
        $agences = $agencesQuery->orderBy('nom')->get(['id', 'nom', 'filiale_id', 'departement_id']);
        $filiales = Filiale::where('actif', true)->orderBy('nom')->get(['id', 'nom']);

        // Déterminer la filiale de l'utilisateur pour l'assignation automatique
        $userFilialeId = null;
        $isSuperAdmin = $user && $user->isSuperAdmin();
        $isAdmin = $user && $user->isAdmin();
        $isRh = $user && $user->isRh();

        // Pour les admins et RH, utiliser leur filiale assignée ou celle de leur profil
        if (($isAdmin || $isRh) && $user && ! $isSuperAdmin) {
            $userFiliales = $user->filiales()->get();
            if ($userFiliales->count() > 0) {
                // Prendre la première filiale assignée
                $userFilialeId = $userFiliales->first()->id;
            } elseif ($user->profil && $user->profil->filiale_id) {
                // Sinon, utiliser la filiale du profil
                $userFilialeId = $user->profil->filiale_id;
            }
        } elseif ($user && $user->profil && $user->profil->filiale_id) {
            // Pour les autres utilisateurs, utiliser la filiale de leur profil
            $userFilialeId = $user->profil->filiale_id;
        }

        return Inertia::render('profils/Create', [
            'profils' => $profils,
            'departements' => $departements,
            'agences' => $agences,
            'directions' => $this->directionsConnues(),
            'filiales' => $filiales,
            'fonctions' => $this->fonctionOptions(),
            'userFilialeId' => $userFilialeId,
            'isSuperAdmin' => $isSuperAdmin,
            'etapes' => StaffDossierEtapes::pourCreation($user),
        ]);
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $user = Auth::user();
        $peutSensibles = StaffDossierEtapes::peutVoirRemuneration($user);

        $this->viderChampsOptionnels($request, [
            'remuneration_date_effet',
            'remuneration_date_decision',
            'remuneration_nouveau_brut',
            'remuneration_nouveau_net',
            'remuneration_motif',
            'remuneration_commentaire',
            'motif_arrivee',
            'date_naissance',
            'date_debut_contrat',
            'date_fin_contrat',
            'date_embauche',
            'date_debut_essai',
            'date_fin_essai',
            'date_derniere_affectation',
            'responsable_fonctionnel_id',
            'nombre_supervises',
            'nombre_enfants',
        ]);

        $rules = [
            'nom' => 'required|string|max:255',
            'prenom' => 'required|string|max:255',
            'fonction' => ['nullable', 'string', 'max:255'],
            'departement' => 'nullable|string',
            'email' => ['nullable', 'email', 'unique:profiles,email', 'unique:users,email'],
            'telephone' => ['nullable', 'string', 'max:64', 'regex:/^[0-9+\\s\\/.()-]{6,64}$/'],
            'site' => 'nullable|string|max:100',
            'numero_compte' => 'nullable|string|max:255',
            'code_agence' => 'nullable|string|max:255',
            'filiale_id' => 'nullable|integer|exists:filiales,id',
            'type_contrat' => 'nullable|in:CDI,CDD,Stagiaire,Autre',
            'statut' => 'nullable|in:actif,inactif,suspendu,sorti',
            'statut_rh' => 'nullable|string|max:255',
            'type_office' => 'nullable|in:Back Office,Front Office',
            'n_plus_1_id' => 'nullable|exists:profiles,id',
            'date_entree' => 'nullable|date',
            'motif_arrivee' => 'nullable|string|max:255',
        ] + $this->rhFieldRules();

        $rules += $this->reglesPiecesDossier();

        if ($peutSensibles) {
            $rules += $this->remunerationRules();
            $rules['remuneration_piece'] = 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120';
        }

        $ayants = $request->input('ayants_droit');
        if (is_array($ayants)) {
            foreach ($ayants as $index => $ligne) {
                if (is_array($ligne) && ($ligne['date_naissance'] ?? null) === '') {
                    $ayants[$index]['date_naissance'] = null;
                }
            }
            $request->merge(['ayants_droit' => $ayants]);
        }

        if (in_array($request->input('type_contrat'), ['CDD', 'Stagiaire'], true)) {
            $rules['date_fin_contrat'] = 'required|date';
        }

        if ($erreurEnvoi = $this->erreurEnvoiPiece($request)) {
            return back()->withErrors($erreurEnvoi)->withInput();
        }

        $validated = $request->validate($rules, $this->messagesPiecesDossier());

        // Générer automatiquement le matricule
        $validated['matricule'] = Profil::generateMatricule();

        // Calculer automatiquement N+2 : le N+1 du N+1
        $nPlus2Id = null;
        if (! empty($validated['n_plus_1_id'])) {
            $nPlus1 = Profil::find($validated['n_plus_1_id']);
            // Ne pas permettre que le N+2 soit le même que le N+1 (éviter les boucles)
            if ($nPlus1 && $nPlus1->n_plus_1_id && $nPlus1->n_plus_1_id != $validated['n_plus_1_id']) {
                $nPlus2Id = $nPlus1->n_plus_1_id;
            }
        }

        // Déterminer la filiale à assigner
        $filialeId = $validated['filiale_id'] ?? null;

        // Si filiale_id n'est pas fourni, essayer de le déduire
        if (! $filialeId) {
            // 1. Essayer depuis le site/agence sélectionné
            if (! empty($validated['site'])) {
                $agence = Agence::where('nom', $validated['site'])->first();
                if ($agence && $agence->filiale_id) {
                    $filialeId = $agence->filiale_id;
                }
            }

            // 2. Pour les admins et RH, utiliser leur filiale assignée
            $isSuperAdmin = $user && $user->isSuperAdmin();
            $isAdmin = $user && $user->isAdmin();
            $isRh = $user && $user->isRh();

            if (! $filialeId && ($isAdmin || $isRh) && ! $isSuperAdmin) {
                $userFiliales = $user->filiales()->get();
                if ($userFiliales->count() > 0) {
                    // Prendre la première filiale assignée
                    $filialeId = $userFiliales->first()->id;
                } elseif ($user->profil && $user->profil->filiale_id) {
                    // Sinon, utiliser la filiale du profil
                    $filialeId = $user->profil->filiale_id;
                }
            }

            // 3. Pour les autres utilisateurs, utiliser la filiale de leur profil
            if (! $filialeId && $user && $user->profil && $user->profil->filiale_id) {
                $filialeId = $user->profil->filiale_id;
            }
        }

        $data = [
            'nom' => $validated['nom'],
            'prenom' => $validated['prenom'],
            'matricule' => $validated['matricule'],
            'fonction' => $validated['fonction'] ?? null,
            'departement' => $validated['departement'] ?? null,
            'email' => $validated['email'] ?? null,
            'telephone' => $validated['telephone'] ?? null,
            'site' => $validated['site'] ?? null,
            'numero_compte' => $validated['numero_compte'] ?? null,
            'code_agence' => $validated['code_agence'] ?? null,
            'filiale_id' => $filialeId,
            'type_contrat' => $validated['type_contrat'] ?? null,
            'statut' => $validated['statut'] ?? 'actif',
            'pointage_statut' => Profil::POINTAGE_EN_ATTENTE,
            'pointage_demande_at' => now(),
            'pointage_demande_par' => $user?->id,
            'statut_rh' => $validated['statut_rh'] ?? null,
            'type_office' => $validated['type_office'] ?? null,
            'n_plus_1_id' => $validated['n_plus_1_id'] ?? null,
            'n_plus_2_id' => $nPlus2Id,
        ];

        $dateEntree = $validated['date_entree'] ?? null;
        if (is_string($dateEntree) && trim($dateEntree) === '') {
            $dateEntree = null;
        }
        if ($dateEntree !== null) {
            $data['date_entree'] = $dateEntree;
        }

        $data = array_merge($data, $this->rhPayload($validated));

        if (filled($data['statut_professionnel'] ?? null)) {
            $data['statut'] = $data['statut_professionnel'] === 'sorti' ? 'inactif' : 'actif';
        } elseif (($data['statut'] ?? null) === 'suspendu') {
            $data['statut_professionnel'] = 'suspendu';
            $data['statut'] = 'actif';
        } elseif (($data['statut'] ?? null) === 'sorti') {
            $data['statut_professionnel'] = 'sorti';
            $data['statut'] = 'inactif';
        }

        $provisioner = app(ProfilUserProvisioningService::class);
        $mouvementService = app(ProfilMouvementService::class);
        $pointageService = app(ProfilPointageService::class);

        $hadEmail = trim((string) ($data['email'] ?? '')) !== '';

        [$profil, $createdUser] = DB::transaction(function () use ($data, $provisioner, $mouvementService, $user, $validated, $peutSensibles, $request) {
            $profil = Profil::create($data);
            $profil->refresh();

            if (! $profil->date_entree && $profil->created_at) {
                $profil->date_entree = $profil->created_at->toDateString();
                $profil->save();
            }

            $this->stockerPiecesDossier($profil, $request);

            $created = $provisioner->provisionUserForProfil($profil);
            $mouvementService->enregistrerArrivee(
                $profil,
                $profil->date_entree ?? $profil->created_at,
                filled($validated['motif_arrivee'] ?? null) ? $validated['motif_arrivee'] : 'Enrôlement staff',
                $user,
            );

            if ($peutSensibles) {
                $this->enregistrerRemunerationInitiale($profil, $validated, $user, $request->file('remuneration_piece'));
            }

            return [$profil, $created];
        });

        $itNotifie = $pointageService->notifierDemande($profil, $user);

        $message = 'Profil créé avec succès. Le collaborateur est en attente de pointage.';
        if ($itNotifie) {
            $message .= ' L\'équipe IT a été notifiée pour l\'enregistrer sur la plateforme de pointage.';
        } else {
            $message .= ' Aucun compte IT actif n\'a été trouvé pour la notification.';
        }
        if (! $hadEmail) {
            $message .= ' Aucun compte utilisateur : renseignez un e-mail pour activer la connexion.';
        } elseif ($createdUser?->wasRecentlyCreated) {
            $message .= ' Un compte utilisateur a été créé avec le mot de passe par défaut (changement obligatoire à la première connexion).';
        } elseif ($createdUser) {
            $message .= ' Compte utilisateur existant associé à cet e-mail.';
        }

        return redirect()->route('profils.index')
            ->with('success', $message);
    }

    /**
     * Display the specified resource.
     */
    public function show(Profil $profil)
    {
        $user = Auth::user();

        // Vérifier l'accès : super admin peut voir tout, sinon vérifier les filiales
        if (! $this->canAccessProfil($profil, $user)) {
            abort(403, 'Vous n\'avez pas accès à ce profil.');
        }

        $profil->load([
            'documentsAnnexes',
            'nPlus1:id,nom,prenom,matricule',
            'filiale:id,nom',
            'responsableFonctionnel:id,nom,prenom,matricule',
            'nPlus2:id,nom,prenom,matricule',
            'subordonnes:id,nom,prenom,matricule',
            'mouvements' => fn ($q) => $q
                ->with([
                    'nPlus1Avant:id,nom,prenom,matricule',
                    'nPlus1Apres:id,nom,prenom,matricule',
                    'createur:id,name',
                ])
                ->limit(20),
        ]);

        // Préparer les données avec les relations en snake_case pour le frontend
        $profilData = $profil->toArray();
        $profilData['n_plus_1'] = $profil->nPlus1 ? $profil->nPlus1->only(['id', 'nom', 'prenom', 'matricule']) : null;
        $profilData['responsable_fonctionnel'] = $profil->responsableFonctionnel
            ? $profil->responsableFonctionnel->only(['id', 'nom', 'prenom', 'matricule'])
            : null;
        $profilData['piece_identite_depose_le'] = $this->dateDepotPiece($profil->piece_identite_chemin);
        $profilData['document_contrat_depose_le'] = $this->dateDepotPiece($profil->document_contrat_chemin);
        $profilData['photo_identite'] = filled($profil->photo_identite_chemin);
        $profilData['cv_depose_le'] = $this->dateDepotPiece($profil->cv_chemin);
        unset($profilData['piece_identite_chemin'], $profilData['document_contrat_chemin'], $profilData['photo_identite_chemin'], $profilData['cv_chemin']);
        $profilData['n_plus_2'] = $profil->nPlus2 ? $profil->nPlus2->only(['id', 'nom', 'prenom', 'matricule']) : null;
        $profilData['subordonnes'] = $profil->subordonnes->map(function ($sub) {
            return $sub->only(['id', 'nom', 'prenom', 'matricule']);
        })->toArray();

        $profilData['email'] = $profil->email;
        $profilData['date_entree'] = ($profil->date_entree ?? $profil->created_at)?->format('Y-m-d');
        $profilData['date_sortie'] = $profil->date_sortie?->format('Y-m-d');
        $profilData['motif_depart'] = $profil->motif_depart;
        $profilData['pointage_statut_label'] = $profil->pointageStatutLabel();
        $profilData['compte_utilisateur'] = $this->compteUtilisateurPourProfil($profil);
        $profilData['mouvements'] = $profil->mouvements->map(function ($m) {
            return [
                'id' => $m->id,
                'type' => $m->type,
                'type_label' => $m->typeLabel(),
                'date_effet' => $m->date_effet?->format('Y-m-d'),
                'motif' => $m->motif,
                'fonction_avant' => $m->fonction_avant,
                'fonction_apres' => $m->fonction_apres,
                'departement_avant' => $m->departement_avant,
                'departement_apres' => $m->departement_apres,
                'site_avant' => $m->site_avant,
                'site_apres' => $m->site_apres,
                'createur' => $m->createur?->name,
            ];
        })->values();

        $profilData['formations'] = $profil->formations()
            ->orderByDesc('id')
            ->get()
            ->map(fn (ProfilFormation $ligne) => [
                'id' => $ligne->id,
                'type' => $ligne->type,
                'type_label' => $ligne->typeLabel(),
                'intitule' => $ligne->intitule,
                'organisme' => $ligne->organisme,
                'annee' => $ligne->annee,
                'piece_nom' => $ligne->piece_nom,
            ])
            ->values();

        $profilData['remunerations'] = [];
        $profilData['evaluations'] = [];

        if (StaffDossierEtapes::autorise($user, StaffDossierEtapes::REMUNERATION)) {
            $profilData['remunerations'] = $profil->remunerations()
                ->orderBy('date_effet')
                ->get()
                ->map(fn (ProfilRemuneration $ligne) => [
                    'id' => $ligne->id,
                    'date_effet' => $ligne->date_effet?->format('Y-m-d'),
                    'date_decision' => $ligne->date_decision?->format('Y-m-d'),
                    'ancien_brut' => $ligne->ancien_brut,
                    'nouveau_brut' => $ligne->nouveau_brut,
                    'ancien_net' => $ligne->ancien_net,
                    'nouveau_net' => $ligne->nouveau_net,
                    'motif' => $ligne->motif,
                    'motif_label' => $ligne->motifLabel(),
                    'commentaire' => $ligne->commentaire,
                    'piece_nom' => $ligne->piece_nom,
                ])
                ->values();
        }

        if (StaffDossierEtapes::autorise($user, StaffDossierEtapes::EVALUATION)) {
            $profilData['evaluations'] = $profil->evaluations()
                ->orderByDesc('annee')
                ->get()
                ->map(fn (ProfilEvaluation $ligne) => [
                    'id' => $ligne->id,
                    'annee' => $ligne->annee,
                    'statut_evaluation' => $ligne->statut_evaluation,
                    'note_finale' => $ligne->note_finale,
                    'positionnement' => $ligne->positionnement,
                    'position_9box_precedente' => $ligne->position_9box_precedente,
                    'position_9box_actuelle' => $ligne->position_9box_actuelle,
                    'parcours_annee' => $ligne->parcours_annee,
                    'mdv_precedent' => $ligne->mdv_precedent,
                    'mdv_actuel' => $ligne->mdv_actuel,
                    'risque_depart' => $ligne->risque_depart,
                    'risque_label' => $ligne->risqueLabel(),
                    'prochain_poste' => $ligne->prochain_poste,
                    'readiness' => $ligne->readiness,
                    'forces' => $ligne->forces,
                    'gaps' => $ligne->gaps,
                    'adn_cofina' => $ligne->adn_cofina,
                    'competences_techniques' => $ligne->competences_techniques,
                    'engagement' => $ligne->engagement,
                    'commentaire' => $ligne->commentaire,
                ])
                ->values();
        }

        return Inertia::render('profils/Show', [
            'profil' => $profilData,
            'etapes' => StaffDossierEtapes::pour($user),
            'peutGerer' => $user->isAdmin() || $user->isRh() || $user->isResponsableRh(),
        ]);
    }

    /**
     * Compte User lié au profil (même e-mail).
     *
     * @return array{id: int, email: string, name: string}|null
     */
    private function compteUtilisateurPourProfil(Profil $profil): ?array
    {
        $email = strtolower(trim((string) $profil->email));
        if ($email === '') {
            return null;
        }

        $user = User::query()
            ->whereRaw('LOWER(TRIM(email)) = ?', [$email])
            ->first(['id', 'email', 'name']);

        if ($user === null) {
            return null;
        }

        return [
            'id' => (int) $user->id,
            'email' => $user->email,
            'name' => $user->name,
        ];
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Profil $profil)
    {
        $user = Auth::user();

        // Vérifier l'accès : super admin peut voir tout, sinon vérifier les filiales
        if (! $this->canAccessProfil($profil, $user)) {
            abort(403, 'Vous n\'avez pas accès à ce profil.');
        }

        $profilsQuery = Profil::where('id', '!=', $profil->id);
        $profilsQuery = $this->applyFilialeFilter($profilsQuery, $user);
        $profils = $profilsQuery->orderBy('nom')
            ->get(['id', 'nom', 'prenom', 'matricule']);
        $departements = $this->departementsActifs();
        $agencesQuery = $this->filterAgencesByFiliale($user);
        $agences = $agencesQuery->orderBy('nom')->get(['id', 'nom', 'filiale_id', 'departement_id']);
        $filiales = Filiale::where('actif', true)->orderBy('nom')->get(['id', 'nom']);

        $profil->load('documentsAnnexes');

        return Inertia::render('profils/Edit', [
            'profil' => $profil,
            'profils' => $profils,
            'departements' => $departements,
            'agences' => $agences,
            'directions' => $this->directionsConnues(),
            'filiales' => $filiales,
            'fonctions' => $this->fonctionOptions($profil->fonction),
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, Profil $profil)
    {
        $user = Auth::user();

        // Vérifier l'accès : super admin peut modifier tout, sinon vérifier les filiales
        if (! $this->canAccessProfil($profil, $user)) {
            abort(403, 'Vous n\'avez pas accès à ce profil.');
        }

        $linkedUserId = User::query()
            ->whereRaw('LOWER(TRIM(email)) = ?', [strtolower(trim((string) $request->input('email', $profil->email ?? '')))])
            ->value('id');

        $ayants = $request->input('ayants_droit');
        if (is_array($ayants)) {
            foreach ($ayants as $index => $ligne) {
                if (is_array($ligne) && ($ligne['date_naissance'] ?? null) === '') {
                    $ayants[$index]['date_naissance'] = null;
                }
            }
            $request->merge(['ayants_droit' => $ayants]);
        }

        $rules = [
            'nom' => 'sometimes|required|string|max:255',
            'prenom' => 'sometimes|required|string|max:255',
            'matricule' => 'sometimes|required|string|max:50|unique:profiles,matricule,'.$profil->id,
            'fonction' => ['nullable', 'string', 'max:255'],
            'departement' => 'nullable|string',
            'email' => [
                'nullable',
                'email',
                Rule::unique('profiles', 'email')->ignore($profil->id),
                Rule::unique('users', 'email')->ignore($linkedUserId),
            ],
            'telephone' => ['nullable', 'string', 'max:64', 'regex:/^[0-9+\\s\\/.()-]{6,64}$/'],
            'site' => 'nullable|string|max:100',
            'numero_compte' => 'nullable|string|max:255',
            'code_agence' => 'nullable|string|max:255',
            'filiale_id' => 'nullable|integer|exists:filiales,id',
            'type_contrat' => 'nullable|in:CDI,CDD,Stagiaire,Autre',
            'statut' => 'nullable|in:actif,inactif',
            'statut_rh' => 'nullable|string|max:255',
            'type_office' => 'nullable|in:Back Office,Front Office',
            'n_plus_1_id' => 'nullable|exists:profiles,id',
            'date_entree' => 'nullable|date',
            'date_sortie' => 'nullable|date',
            'motif_depart' => 'nullable|string|max:255',
        ] + $this->rhFieldRules() + [
            'signature' => 'nullable|string',
            'replace_signature' => 'nullable|boolean',
            'signature_file' => 'nullable|image|max:2048',
        ] + $this->reglesPiecesDossier();

        if (in_array($request->input('type_contrat'), ['CDD', 'Stagiaire'], true)) {
            $rules['date_fin_contrat'] = 'required|date';
        }

        if ($erreurEnvoi = $this->erreurEnvoiPiece($request)) {
            return back()->withErrors($erreurEnvoi)->withInput();
        }

        $validated = $request->validate($rules, $this->messagesPiecesDossier());

        // Calculer automatiquement N+2 : le N+1 du N+1
        $nPlus2Id = null;
        if (! empty($validated['n_plus_1_id'])) {
            // Ne pas permettre qu'un profil soit son propre N+1
            if ($validated['n_plus_1_id'] != $profil->id) {
                $nPlus1 = Profil::find($validated['n_plus_1_id']);
                // Ne pas permettre que le N+2 soit le même que le N+1
                if ($nPlus1 && $nPlus1->n_plus_1_id && $nPlus1->n_plus_1_id != $validated['n_plus_1_id']) {
                    $nPlus2Id = $nPlus1->n_plus_1_id;
                }
            }
        }

        $validated['n_plus_2_id'] = $nPlus2Id;

        if (array_key_exists('date_entree', $validated) && blank($validated['date_entree'])) {
            $validated['date_entree'] = $profil->created_at?->toDateString();
        }

        $signaturePayload = $validated['signature'] ?? null;
        $replaceSignature = (bool) ($validated['replace_signature'] ?? false);
        unset($validated['signature'], $validated['replace_signature'], $validated['signature_file'], $validated['piece_identite'], $validated['document_contrat'], $validated['photo_identite']);

        $validated = array_merge($validated, $this->rhPayload($validated));

        if (filled($validated['statut_professionnel'] ?? null)) {
            $validated['statut'] = $validated['statut_professionnel'] === 'sorti' ? 'inactif' : 'actif';
        }

        // Vérifier si le N+1 a changé
        $nPlus1Changed = isset($validated['n_plus_1_id']) && $profil->n_plus_1_id != $validated['n_plus_1_id'];

        $mouvementService = app(ProfilMouvementService::class);
        $snapshotAvant = $mouvementService->snapshot($profil);
        $snapshotAvant['statut'] = $profil->statut;

        $profil->update($validated);
        $profil->refresh();
        $this->stockerPiecesDossier($profil, $request);

        $signatureService = app(ProfilSignatureService::class);
        if ($request->hasFile('signature_file')) {
            $signatureService->storeFromUpload($profil, $request->file('signature_file'), true);
        } elseif ($signaturePayload) {
            $signatureService->attachToProfilAfterFirstSignature(
                $profil,
                $signaturePayload,
                $replaceSignature
            );
        }

        app(ProfilUserProvisioningService::class)->provisionUserForProfil($profil);

        $mouvementService->enregistrerDepuisMiseAJourProfil($profil, $snapshotAvant, $user);

        // Si le N+1 a changé, recalculer les N+2 de tous les subordonnés
        if ($nPlus1Changed) {
            $subordonnes = Profil::where('n_plus_1_id', $profil->id)->get();
            foreach ($subordonnes as $subordonne) {
                $subordonneNPlus2Id = null;
                if ($profil->n_plus_1_id) {
                    $subordonneNPlus2Id = $profil->n_plus_1_id;
                }
                $subordonne->update(['n_plus_2_id' => $subordonneNPlus2Id]);
            }
        }

        return redirect()->route('profils.show', $profil)
            ->with('success', 'Profil mis à jour avec succès !');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Profil $profil)
    {
        $user = Auth::user();

        // Vérifier l'accès : super admin peut supprimer tout, sinon vérifier les filiales
        if (! $this->canAccessProfil($profil, $user)) {
            abort(403, 'Vous n\'avez pas accès à ce profil.');
        }

        $profil->delete();

        return redirect()->route('profils.index')
            ->with('success', 'Profil supprimé avec succès !');
    }

    /**
     * @param  list<string>  $cles
     */
    private function viderChampsOptionnels(Request $request, array $cles): void
    {
        $vides = [];
        foreach ($cles as $cle) {
            if ($request->input($cle) === '') {
                $vides[$cle] = null;
            }
        }

        if ($vides !== []) {
            $request->merge($vides);
        }
    }

    /**
     * @return array<string, string>
     */
    private function remunerationRules(): array
    {
        return [
            'remuneration_date_effet' => 'nullable|date|required_with:remuneration_nouveau_brut,remuneration_nouveau_net',
            'remuneration_date_decision' => 'nullable|date',
            'remuneration_nouveau_brut' => 'nullable|numeric|min:0|required_with:remuneration_nouveau_net',
            'remuneration_nouveau_net' => 'nullable|numeric|min:0|required_with:remuneration_nouveau_brut',
            'remuneration_motif' => 'nullable|in:embauche,augmentation,promotion,revision',
            'remuneration_commentaire' => 'nullable|string|max:2000',
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     */
    private function enregistrerRemunerationInitiale(Profil $profil, array $validated, ?User $user, $piece = null): void
    {
        $brut = $validated['remuneration_nouveau_brut'] ?? null;
        $net = $validated['remuneration_nouveau_net'] ?? null;

        if ($brut === null || $net === null) {
            return;
        }

        $chemin = null;
        $nomPiece = null;
        if ($piece) {
            $chemin = $piece->store("profils/{$profil->id}/remuneration", 'local');
            $nomPiece = $piece->getClientOriginalName();
        }

        ProfilRemuneration::create([
            'profil_id' => $profil->id,
            'date_effet' => $validated['remuneration_date_effet'] ?? $profil->date_embauche ?? $profil->date_entree,
            'date_decision' => $validated['remuneration_date_decision'] ?? null,
            'ancien_brut' => null,
            'nouveau_brut' => $brut,
            'ancien_net' => null,
            'nouveau_net' => $net,
            'motif' => $validated['remuneration_motif'] ?? ProfilRemuneration::MOTIF_EMBAUCHE,
            'commentaire' => $validated['remuneration_commentaire'] ?? null,
            'piece_nom' => $nomPiece,
            'piece_chemin' => $chemin,
            'created_by' => $user?->id,
        ]);
    }

    public function definirNPlus1(Request $request, Profil $profil)
    {
        $user = Auth::user();

        if (! $this->canAccessProfil($profil, $user)) {
            abort(403, 'Vous n\'avez pas accès à ce profil.');
        }

        $validated = $request->validate([
            'n_plus_1_id' => ['required', 'integer', 'exists:profiles,id', Rule::notIn([$profil->id])],
        ], [
            'n_plus_1_id.required' => 'Choisissez le N+1.',
            'n_plus_1_id.not_in' => 'Un collaborateur ne peut pas être son propre N+1.',
        ]);

        $nPlus1 = Profil::query()->findOrFail($validated['n_plus_1_id']);
        if (! $this->canAccessProfil($nPlus1, $user)) {
            abort(403, 'Vous n\'avez pas accès au profil choisi comme N+1.');
        }

        $vus = [$profil->id => true];
        for ($courant = $nPlus1; $courant !== null; $courant = $courant->n_plus_1_id ? Profil::query()->find($courant->n_plus_1_id) : null) {
            if (isset($vus[$courant->id])) {
                return back()->withErrors([
                    'n_plus_1_id' => 'Ce choix créerait une boucle : '.$nPlus1->prenom.' '.$nPlus1->nom.' dépend déjà de '.$profil->prenom.' '.$profil->nom.'.',
                ]);
            }
            $vus[$courant->id] = true;
        }

        if ((int) $profil->n_plus_1_id === $nPlus1->id) {
            return back()->with('success', 'Ce N+1 est déjà enregistré.');
        }

        app(ProfilMouvementService::class)->definirNPlus1($profil, $nPlus1);

        return back()->with('success', $nPlus1->prenom.' '.$nPlus1->nom.' est maintenant le N+1 de '.$profil->prenom.' '.$profil->nom.'.');
    }

    public function enregistrerRemuneration(Request $request, Profil $profil)
    {
        $user = Auth::user();

        if (! $this->canAccessProfil($profil, $user) || ! StaffDossierEtapes::peutVoirRemuneration($user)) {
            abort(403, 'Vous n\'avez pas accès à la rémunération de ce profil.');
        }

        $validated = $request->validate([
            'date_effet' => 'required|date',
            'date_decision' => 'nullable|date',
            'nouveau_brut' => 'required|numeric|min:0',
            'nouveau_net' => 'required|numeric|min:0',
            'motif' => 'required|in:embauche,augmentation,promotion,revision',
            'commentaire' => 'nullable|string|max:2000',
            'piece' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ], [
            'date_effet.required' => 'La date d’effet est obligatoire.',
            'nouveau_brut.required' => 'Le salaire brut est obligatoire.',
            'nouveau_net.required' => 'Le salaire net est obligatoire.',
            'motif.required' => 'Le motif est obligatoire.',
            'piece.mimes' => 'La pièce justificative doit être un PDF ou une image JPG ou PNG.',
            'piece.max' => 'La pièce justificative ne doit pas dépasser 5 Mo.',
        ]);

        $precedente = $profil->remunerations()
            ->whereDate('date_effet', '<=', $validated['date_effet'])
            ->orderByDesc('date_effet')
            ->orderByDesc('id')
            ->first();

        $chemin = null;
        $nomPiece = null;
        $piece = $request->file('piece');
        if ($piece) {
            $chemin = $piece->store("profils/{$profil->id}/remuneration", 'local');
            $nomPiece = $piece->getClientOriginalName();
        }

        ProfilRemuneration::create([
            'profil_id' => $profil->id,
            'date_effet' => $validated['date_effet'],
            'date_decision' => $validated['date_decision'] ?? null,
            'ancien_brut' => $precedente?->nouveau_brut,
            'nouveau_brut' => $validated['nouveau_brut'],
            'ancien_net' => $precedente?->nouveau_net,
            'nouveau_net' => $validated['nouveau_net'],
            'motif' => $validated['motif'],
            'commentaire' => $validated['commentaire'] ?? null,
            'piece_nom' => $nomPiece,
            'piece_chemin' => $chemin,
            'created_by' => $user?->id,
        ]);

        return back()->with('success', 'Rémunération enregistrée.');
    }

    public function enregistrerFormation(Request $request, Profil $profil)
    {
        $user = Auth::user();

        if (! $this->canAccessProfil($profil, $user)) {
            abort(403, 'Vous n\'avez pas accès à ce profil.');
        }

        $fichier = $request->file('piece');
        if ($fichier && ! $fichier->isValid()) {
            $tropVolumineux = in_array($fichier->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true);

            return back()->withErrors([
                'piece' => $tropVolumineux
                    ? 'La pièce dépasse la taille autorisée de 5 Mo.'
                    : 'La pièce n’a pas pu être envoyée. Choisissez un PDF ou une image JPG ou PNG.',
            ]);
        }

        $validated = $request->validate([
            'type' => 'required|in:formation,certificat',
            'intitule' => 'required|string|max:180',
            'organisme' => 'nullable|string|max:180',
            'annee' => 'nullable|integer|min:1950|max:2100',
            'piece' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ], [
            'type.required' => 'Choisissez une formation ou un certificat.',
            'intitule.required' => 'L’intitulé est obligatoire.',
            'annee.integer' => 'L’année doit être un nombre.',
            'annee.min' => 'L’année n’est pas valide.',
            'annee.max' => 'L’année n’est pas valide.',
            'piece.mimes' => 'La pièce doit être un PDF ou une image JPG ou PNG.',
            'piece.max' => 'La pièce ne doit pas dépasser 5 Mo.',
            'piece.uploaded' => 'La pièce n’a pas pu être envoyée. Le fichier doit faire moins de 5 Mo.',
        ]);

        $chemin = null;
        $nomPiece = null;
        if ($fichier) {
            $chemin = $fichier->store("profils/{$profil->id}/formations", 'local');
            $nomPiece = $fichier->getClientOriginalName();
        }

        $profil->formations()->create([
            'type' => $validated['type'],
            'intitule' => trim($validated['intitule']),
            'organisme' => filled($validated['organisme'] ?? null) ? trim($validated['organisme']) : null,
            'annee' => $validated['annee'] ?? null,
            'piece_nom' => $nomPiece,
            'piece_chemin' => $chemin,
        ]);

        return back()->with('success', 'Formation enregistrée.');
    }

    public function supprimerFormation(Profil $profil, ProfilFormation $formation)
    {
        $user = Auth::user();

        if (! $this->canAccessProfil($profil, $user)) {
            abort(403, 'Vous n\'avez pas accès à ce profil.');
        }

        if ($formation->profil_id !== $profil->id) {
            abort(404);
        }

        $this->remplacerPiece($formation->piece_chemin);
        $formation->delete();

        return back()->with('success', 'Formation retirée.');
    }

    public function voirPieceFormation(Profil $profil, ProfilFormation $formation)
    {
        $user = Auth::user();

        if (! $this->canAccessProfil($profil, $user)) {
            abort(403, 'Vous n\'avez pas accès à ce profil.');
        }

        if ($formation->profil_id !== $profil->id || ! filled($formation->piece_chemin) || ! Storage::disk('local')->exists($formation->piece_chemin)) {
            abort(404);
        }

        return Storage::disk('local')->response($formation->piece_chemin, $formation->piece_nom ?: basename($formation->piece_chemin));
    }

    public function enregistrerDocument(Request $request, Profil $profil)
    {
        $user = Auth::user();

        if (! $this->canAccessProfil($profil, $user)) {
            abort(403, 'Vous n\'avez pas accès à ce profil.');
        }

        $erreurEnvoi = $this->erreurEnvoiPiece($request);
        if ($erreurEnvoi !== null) {
            return back()->withErrors($erreurEnvoi);
        }

        $request->validate($this->reglesPiecesDossier(), $this->messagesPiecesDossier());

        if (! $request->hasFile('piece_identite') && ! $request->hasFile('document_contrat') && ! $request->hasFile('photo_identite') && ! $request->hasFile('autre_document') && ! $request->hasFile('cv')) {
            return back()->withErrors([
                'piece_identite' => 'Choisissez une image ou un PDF.',
            ]);
        }

        $this->stockerPiecesDossier($profil, $request);
        $this->stockerDocumentAnnexe($profil, $request);

        return back()->with('success', 'Document enregistré.');
    }

    public function voirDocument(Profil $profil, string $type)
    {
        $user = Auth::user();

        if (! $this->canAccessProfil($profil, $user)) {
            abort(403, 'Vous n\'avez pas accès à ce profil.');
        }

        $pieces = [
            'piece-identite' => [$profil->piece_identite_chemin, $profil->piece_identite_nom],
            'contrat' => [$profil->document_contrat_chemin, $profil->document_contrat_nom],
            'photo' => [$profil->photo_identite_chemin, $profil->photo_identite_nom],
            'cv' => [$profil->cv_chemin, $profil->cv_nom],
        ];

        if (! isset($pieces[$type])) {
            abort(404);
        }

        [$chemin, $nom] = $pieces[$type];

        if (! filled($chemin) || ! Storage::disk('local')->exists($chemin)) {
            abort(404);
        }

        return Storage::disk('local')->response($chemin, $nom ?: basename($chemin));
    }

    public function voirDocumentAnnexe(Profil $profil, ProfilDocument $document)
    {
        $this->autoriserDocumentAnnexe($profil, $document);

        if (! Storage::disk('local')->exists($document->chemin)) {
            abort(404);
        }

        return Storage::disk('local')->response($document->chemin, $document->nom);
    }

    public function supprimerDocumentAnnexe(Profil $profil, ProfilDocument $document)
    {
        $this->autoriserDocumentAnnexe($profil, $document);

        $this->remplacerPiece($document->chemin);
        $document->delete();

        return back()->with('success', 'Document retiré.');
    }

    public function definirCv(Profil $profil, ProfilDocument $document)
    {
        $this->autoriserDocumentAnnexe($profil, $document);

        $deja = (int) $profil->cv_document_id === (int) $document->id;
        $profil->update([
            'cv_document_id' => $deja ? null : $document->id,
        ]);

        return back()->with('success', $deja
            ? 'Ce document n’est plus utilisé comme CV. Le fichier reste dans le dossier.'
            : 'Ce document est utilisé comme CV.');
    }

    private function autoriserDocumentAnnexe(Profil $profil, ProfilDocument $document): void
    {
        $user = Auth::user();

        if (! $this->canAccessProfil($profil, $user)) {
            abort(403, 'Vous n\'avez pas accès à ce document.');
        }

        if ($document->profil_id !== $profil->id) {
            abort(404);
        }
    }

    /**
     * @return array<string, string>
     */
    private function reglesPiecesDossier(): array
    {
        return [
            'piece_identite' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'document_contrat' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'photo_identite' => 'nullable|image|mimes:jpg,jpeg,png|max:5120',
            'autre_document' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'autre_libelle' => 'nullable|string|max:120',
            'cv' => 'nullable|file|mimes:pdf,jpg,jpeg,png|max:5120',
        ];
    }

    /**
     * @return array<string, string>
     */
    private function messagesPiecesDossier(): array
    {
        return [
            'piece_identite.mimes' => 'La pièce d’identité doit être un PDF ou une image JPG ou PNG.',
            'piece_identite.max' => 'La pièce d’identité ne doit pas dépasser 5 Mo.',
            'piece_identite.uploaded' => 'La pièce d’identité n’a pas pu être envoyée. Le fichier doit faire moins de 5 Mo.',
            'document_contrat.mimes' => 'Le contrat doit être un PDF ou une image JPG ou PNG.',
            'document_contrat.max' => 'Le contrat ne doit pas dépasser 5 Mo.',
            'document_contrat.uploaded' => 'Le contrat n’a pas pu être envoyé. Le fichier doit faire moins de 5 Mo.',
            'photo_identite.image' => 'La photo d’identité doit être une image JPG ou PNG.',
            'photo_identite.mimes' => 'La photo d’identité doit être une image JPG ou PNG.',
            'photo_identite.max' => 'La photo d’identité ne doit pas dépasser 5 Mo.',
            'photo_identite.uploaded' => 'La photo d’identité n’a pas pu être envoyée. Le fichier doit faire moins de 5 Mo.',
            'autre_document.mimes' => 'Le document doit être un PDF ou une image JPG ou PNG.',
            'autre_document.max' => 'Le document ne doit pas dépasser 5 Mo.',
            'autre_document.uploaded' => 'Le document n’a pas pu être envoyé. Le fichier doit faire moins de 5 Mo.',
            'autre_libelle.max' => 'L’intitulé ne doit pas dépasser 120 caractères.',
            'cv.mimes' => 'Le CV doit être un PDF ou une image JPG ou PNG.',
            'cv.max' => 'Le CV ne doit pas dépasser 5 Mo.',
            'cv.uploaded' => 'Le CV n’a pas pu être envoyé. Le fichier doit faire moins de 5 Mo.',
        ];
    }

    /**
     * @return array<string, string>|null
     */
    private function erreurEnvoiPiece(Request $request): ?array
    {
        foreach (['piece_identite' => 'La pièce d’identité', 'document_contrat' => 'Le contrat', 'photo_identite' => 'La photo d’identité', 'autre_document' => 'Le document', 'cv' => 'Le CV'] as $champ => $libelle) {
            $fichier = $request->file($champ);
            if (! $fichier || $fichier->isValid()) {
                continue;
            }

            $tropVolumineux = in_array($fichier->getError(), [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true);

            $format = $champ === 'photo_identite'
                ? 'Choisissez une image JPG ou PNG.'
                : 'Choisissez un PDF ou une image JPG ou PNG.';

            return [
                $champ => $tropVolumineux
                    ? $libelle.' dépasse la taille autorisée de 5 Mo.'
                    : $libelle.' n’a pas pu être envoyé. '.$format,
            ];
        }

        return null;
    }

    private function stockerPiecesDossier(Profil $profil, Request $request): void
    {
        $maj = [];

        if ($request->hasFile('piece_identite')) {
            $this->remplacerPiece($profil->piece_identite_chemin);
            $fichier = $request->file('piece_identite');
            $maj['piece_identite_chemin'] = $fichier->store("profils/{$profil->id}", 'local');
            $maj['piece_identite_nom'] = $fichier->getClientOriginalName();
        }

        if ($request->hasFile('photo_identite')) {
            $this->remplacerPiece($profil->photo_identite_chemin);
            $fichier = $request->file('photo_identite');
            $maj['photo_identite_chemin'] = $fichier->store("profils/{$profil->id}", 'local');
            $maj['photo_identite_nom'] = $fichier->getClientOriginalName();
        }

        if ($request->hasFile('document_contrat')) {
            $this->remplacerPiece($profil->document_contrat_chemin);
            $fichier = $request->file('document_contrat');
            $maj['document_contrat_chemin'] = $fichier->store("profils/{$profil->id}", 'local');
            $maj['document_contrat_nom'] = $fichier->getClientOriginalName();
        }

        if ($request->hasFile('cv')) {
            $this->remplacerPiece($profil->cv_chemin);
            $fichier = $request->file('cv');
            $maj['cv_chemin'] = $fichier->store("profils/{$profil->id}", 'local');
            $maj['cv_nom'] = $fichier->getClientOriginalName();
            $maj['cv_document_id'] = null;
        }

        if ($maj !== []) {
            $profil->update($maj);
        }
    }

    private function stockerDocumentAnnexe(Profil $profil, Request $request): void
    {
        if (! $request->hasFile('autre_document')) {
            return;
        }

        $fichier = $request->file('autre_document');
        $nom = $fichier->getClientOriginalName();
        $libelle = trim((string) $request->input('autre_libelle', ''));

        $annexe = $profil->documentsAnnexes()->create([
            'libelle' => $libelle !== '' ? $libelle : $nom,
            'nom' => $nom,
            'chemin' => $fichier->store("profils/{$profil->id}/annexes", 'local'),
        ]);

        if ($this->estUnCv($annexe->libelle) || $this->estUnCv($annexe->nom)) {
            $profil->update(['cv_document_id' => $annexe->id]);
        }
    }

    private function estUnCv(string $nom): bool
    {
        return (bool) preg_match('/\bcv\b|curriculum\s+vitae|\bc\.v\./i', $nom);
    }

    private function dateDepotPiece(?string $chemin): ?string
    {
        if (! filled($chemin) || ! Storage::disk('local')->exists($chemin)) {
            return null;
        }

        return \Carbon\Carbon::createFromTimestamp(Storage::disk('local')->lastModified($chemin))->format('Y-m-d');
    }

    private function remplacerPiece(?string $chemin): void
    {
        if (filled($chemin)) {
            Storage::disk('local')->delete($chemin);
        }
    }

    /**
     * @param  array<int, array<string, mixed>>|null  $lignes
     * @return list<array<string, mixed>>|null
     */
    private function nettoyerPersonnes(?array $lignes, bool $avecNaissance): ?array
    {
        if ($lignes === null) {
            return null;
        }

        $propres = [];
        foreach ($lignes as $ligne) {
            if (! is_array($ligne)) {
                continue;
            }
            $nom = trim((string) ($ligne['nom'] ?? ''));
            if ($nom === '') {
                continue;
            }
            $entree = [
                'nom' => $nom,
                'lien' => trim((string) ($ligne['lien'] ?? '')) ?: null,
            ];
            if ($avecNaissance) {
                $entree['date_naissance'] = filled($ligne['date_naissance'] ?? null) ? $ligne['date_naissance'] : null;
            }
            $propres[] = $entree;
        }

        return $propres === [] ? null : $propres;
    }

    /**
     * @return array<string, string>
     */
    private function rhFieldRules(): array
    {
        return [
            'matricule_sirh' => 'nullable|string|max:64',
            'entite' => 'nullable|string|max:255',
            'nationalite' => 'nullable|string|max:100',
            'genre' => 'nullable|string|max:20',
            'date_naissance' => 'nullable|date',
            'diplome' => 'nullable|string|max:255',
            'age' => 'nullable|integer|min:0|max:120',
            'situation_matrimoniale' => 'nullable|string|max:100',
            'nombre_enfants' => 'nullable|integer|min:0|max:30',
            'numero_cni' => 'nullable|string|max:64',
            'categorie' => 'nullable|string|max:100',
            'duree_contrat' => 'nullable|string|max:100',
            'date_debut_contrat' => 'nullable|date',
            'date_fin_contrat' => 'nullable|date',
            'date_embauche' => 'nullable|date',
            'dossier_a_jour' => 'nullable|boolean',
            'anciennete' => 'nullable|string|max:100',
            'grade' => 'nullable|string|max:100',
            'h' => 'nullable|string|max:50',
            'numero_carte_assurance' => 'nullable|string|max:64',
            'lieu_naissance' => 'nullable|string|max:255',
            'email_personnel' => 'nullable|email|max:255',
            'telephone_professionnel' => ['nullable', 'string', 'max:64', 'regex:/^[0-9+\\s\\/.()-]{6,64}$/'],
            'adresse' => 'nullable|string|max:1000',
            'ayants_droit' => 'nullable|array|max:15',
            'ayants_droit.*.nom' => 'nullable|string|max:255',
            'ayants_droit.*.lien' => 'nullable|string|max:100',
            'ayants_droit.*.date_naissance' => 'nullable|date',
            'adhesion_assurance' => 'nullable|boolean',
            'assureur' => 'nullable|string|max:255',
            'taux_couverture' => 'nullable|string|max:20',
            'beneficiaires_assurance' => 'nullable|array|max:15',
            'beneficiaires_assurance.*.nom' => 'nullable|string|max:255',
            'beneficiaires_assurance.*.lien' => 'nullable|string|max:100',
            'direction' => 'nullable|string|max:255',
            'code_poste' => 'nullable|string|max:64',
            'famille_metier' => 'nullable|string|max:255',
            'niveau' => 'nullable|string|max:100',
            'equipe' => 'nullable|string|max:255',
            'responsable_fonctionnel_id' => 'nullable|exists:profiles,id',
            'niveau_hierarchique' => 'nullable|string|max:100',
            'nombre_supervises' => 'nullable|integer|min:0|max:500',
            'statut_professionnel' => 'nullable|in:actif,suspendu,sorti',
            'date_debut_essai' => 'nullable|date',
            'date_fin_essai' => 'nullable|date',
            'validation_essai' => 'nullable|in:en_cours,valide,non_valide',
            'pays' => 'nullable|string|max:100',
            'ville' => 'nullable|string|max:100',
            'mode_travail' => 'nullable|in:presentiel,hybride,teletravail',
            'date_derniere_affectation' => 'nullable|date',
        ];
    }

    /**
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function rhPayload(array $validated): array
    {
        $payload = [];
        foreach (array_keys($this->rhFieldRules()) as $key) {
            if (str_contains($key, '.') || str_contains($key, '*')) {
                continue;
            }
            if (array_key_exists($key, $validated)) {
                $payload[$key] = $validated[$key];
            }
        }

        if (($payload['situation_matrimoniale'] ?? null) === 'Célibataire') {
            $payload['nombre_enfants'] = null;
            $payload['ayants_droit'] = null;
        } elseif (array_key_exists('ayants_droit', $payload)) {
            $payload['ayants_droit'] = $this->nettoyerPersonnes($payload['ayants_droit'], true);
        }
        if (array_key_exists('beneficiaires_assurance', $payload)) {
            $payload['beneficiaires_assurance'] = $this->nettoyerPersonnes($payload['beneficiaires_assurance'], false);
        }

        return $payload;
    }

    /**
     * Show the import form.
     */
    public function showImport()
    {
        return Inertia::render('profils/Import');
    }

    public function modeleImport(): BinaryFileResponse
    {
        return Excel::download(new ProfilsModeleExport, 'modele_import_profils.xlsx');
    }

    /**
     * Import profiles from Excel file.
     */
    public function import(Request $request)
    {
        $user = Auth::user();

        $request->validate([
            'file' => 'required|mimes:xlsx,xls|max:10240',
        ]);

        set_time_limit(600);

        try {
            $file = $request->file('file');
            $allRows = ProfilExcelImport::readRowsFromPath($file->getRealPath());

            if ($allRows === []) {
                return back()->withErrors(['file' => 'Le fichier Excel est vide.']);
            }

            $headerIndex = ProfilExcelImport::detectHeaderRowIndex($allRows);
            $header = $allRows[$headerIndex];
            $rows = array_slice($allRows, $headerIndex + 1);
            $mappedColumns = ProfilExcelImport::mapColumns($header);
            $mappedColumns = ProfilExcelImport::refineEmailColumnMapping($mappedColumns, $header, $rows);

            // Vérifier que les colonnes obligatoires sont présentes
            if (! isset($mappedColumns['nom']) || ! isset($mappedColumns['prenom'])) {
                return back()->withErrors(['file' => 'Le fichier doit contenir au moins les colonnes "Nom" et "Prénom".']);
            }

            $importWarnings = [];
            if (! isset($mappedColumns['email'])) {
                $importWarnings[] = 'Aucune colonne « Email » détectée dans les en-têtes (recherche sur chaque ligne).';
                    } else {
                $headerLabel = ProfilExcelImport::cellToString($header[$mappedColumns['email']] ?? '');
                if ($headerLabel !== '') {
                    $importWarnings[] = "Colonne e-mail utilisée : « {$headerLabel} ».";
                }
            }

            DB::beginTransaction();

            try {
                $result = app(ProfilBulkImportService::class)->process($rows, $mappedColumns, $headerIndex, $user);

                $imported = $result['imported'];
                $importedWithEmail = $result['imported_with_email'];
                $skipped = $result['skipped'];
                $errors = array_merge($importWarnings, $result['errors']);

                $usersProvisioned = 0;
                if (config('cofina.provision_user_on_profil_create', true) && $result['created_profils'] !== []) {
                    $usersProvisioned = app(ProfilUserProvisioningService::class)
                        ->provisionMany($result['created_profils']);
                }

                $mouvementService = app(ProfilMouvementService::class);
                foreach ($result['new_profils'] ?? [] as $newProfil) {
                    $mouvementService->enregistrerArrivee(
                        $newProfil,
                        $newProfil->date_entree,
                        'Enrôlement staff',
                        $user,
                    );
                }

                DB::commit();

                $emailsFromFile = $result['emails_from_file'];
                $emailsGenerated = $result['emails_generated'];
                $updated = $result['updated'];
                $created = $result['created'];
                $message = "{$imported} profil(s) traité(s) ({$created} créé(s), {$updated} mis à jour)";
                $message .= " — {$importedWithEmail} avec e-mail ({$emailsFromFile} depuis le fichier";
                if ($emailsGenerated > 0) {
                    $message .= ", {$emailsGenerated} généré(s)";
                }
                $message .= ').';
                if ($skipped > 0) {
                    $message .= " {$skipped} ligne(s) ignorée(s).";
                }
                if ($usersProvisioned > 0) {
                    $message .= " {$usersProvisioned} compte(s) utilisateur créé(s).";
                } elseif ($imported > 0 && config('cofina.provision_user_on_profil_create', true)) {
                    $message .= ' Aucun compte utilisateur créé (profils sans e-mail valide).';
                }
                if ($errors !== []) {
                    $message .= "\n\nErreurs / avertissements:\n".implode("\n", array_slice($errors, 0, 50));
                    if (count($errors) > 50) {
                        $message .= "\n... et ".(count($errors) - 50).' autre(s).';
                    }
                }

                return redirect()->route('profils.index')
                    ->with('success', $message)
                    ->with('import_errors', $errors);

            } catch (\Throwable $e) {
                DB::rollBack();
                Log::error('Erreur lors de l\'import Excel: '.$e->getMessage(), ['exception' => $e]);

                return back()->withErrors(['file' => 'Erreur lors de l\'import: '.$e->getMessage()]);
            }

        } catch (\Throwable $e) {
            Log::error('Erreur lors de la lecture du fichier Excel: '.$e->getMessage(), ['exception' => $e]);

            return back()->withErrors(['file' => 'Erreur lors de la lecture du fichier: '.$e->getMessage()]);
        }
    }

    /**
     * Export profiles to Excel file.
     */
    public function export(Request $request)
    {
        $query = $this->filteredProfilsQuery($request);

        $fileName = 'profils_'.date('Y-m-d_His').'.xlsx';

        return Excel::download(new ProfilsExport($query), $fileName);
    }

    /**
     * Extrait les colonnes utiles à la revue des accès.
     */
    public function exportRevueAcces(Request $request)
    {
        $query = $this->filteredProfilsQuery($request);

        $fileName = 'revue_acces_'.date('Y-m-d_His').'.xlsx';

        return Excel::download(new RevueAccesExport($query), $fileName);
    }

    /**
     * @return list<string>
     */
    private function fonctionOptions(?string $include = null): array
    {
        $options = Profil::query()
            ->whereNotNull('fonction')
            ->where('fonction', '!=', '')
            ->distinct()
            ->orderBy('fonction')
            ->pluck('fonction')
            ->map(fn ($fonction) => trim((string) $fonction))
            ->filter()
            ->unique()
            ->values()
            ->all();

        $include = trim((string) $include);
        if ($include !== '' && ! in_array($include, $options, true)) {
            $options[] = $include;
            natcasesort($options);
            $options = array_values($options);
        }

        return $options;
    }

    private function filteredProfilsQuery(Request $request)
    {
        $user = Auth::user();

        $query = Profil::query();

        if ($user) {
            $user->applyProfilVisibilityScope($query);
        } else {
            $query->whereRaw('0 = 1');
        }

        if ($request->has('statut') && $request->statut !== '') {
            $query->where('statut', $request->statut);
        }

        if ($request->has('departement') && $request->departement) {
            $departement = Departement::find($request->departement);
            if ($departement) {
                $query->where('departement', $departement->nom);
            }
        }

        if ($request->has('fonction') && $request->fonction) {
            $query->where('fonction', 'like', "%{$request->fonction}%");
        }

        if ($request->has('site') && $request->site) {
            $agence = Agence::find($request->site);
            if ($agence) {
                $query->where('site', $agence->nom);
            }
        }

        if ($request->has('type_contrat') && $request->type_contrat) {
            $query->where('type_contrat', $request->type_contrat);
        }

        if ($user && $request->filled('entite')) {
            TableauBordRh::appliquerEntite($query, (string) $request->entite, $user);
        }

        if ($request->filled('alerte')) {
            TableauBordRh::appliquerAlerte($query, (string) $request->alerte);
        }

        if ($request->filled('categorie_rh') || $request->filled('sexe')) {
            TableauBordRh::appliquerCategorieRh(
                $query,
                (string) $request->input('categorie_rh', ''),
                $request->filled('sexe') ? (string) $request->sexe : null,
            );
        }

        if ($request->filled('population_rh') || $request->filled('office')) {
            TableauBordRh::appliquerFrontBack(
                $query,
                (string) $request->input('population_rh', ''),
                $request->filled('office') ? (string) $request->office : null,
            );
        }

        if ($request->filled('nationalite_rh')) {
            TableauBordRh::appliquerNationaliteRh($query, (string) $request->nationalite_rh);
        }

        if ($request->filled('contrat_rh')) {
            TableauBordRh::appliquerContratRh($query, (string) $request->contrat_rh);
        }

        if ($request->filled('search')) {
            $this->appliquerRecherche($query, (string) $request->search);
        }

        return $query->orderBy('nom')->orderBy('prenom');
    }

    private function appliquerRecherche($query, string $search): void
    {
        $mots = preg_split('/\s+/u', trim($search), -1, PREG_SPLIT_NO_EMPTY) ?: [];

        foreach ($mots as $mot) {
            $query->where(function ($q) use ($mot) {
                $q->where('nom', 'like', "%{$mot}%")
                    ->orWhere('prenom', 'like', "%{$mot}%")
                    ->orWhere('matricule', 'like', "%{$mot}%")
                    ->orWhere('email', 'like', "%{$mot}%");
            });
        }
    }
}
