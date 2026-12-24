<?php

namespace App\Http\Controllers;

use App\Helpers\FilialeHelper;
use App\Models\Habilitation;
use App\Models\Profil;
use App\Models\ProfilDocument;
use App\Models\Application;
use App\Models\User;
use App\Support\StructureTableau;
use App\Support\TableauBordRh;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        $user = Auth::user();
        $profil = $user?->profil;

        $peutVoirTableauRh = $user && ($user->isResponsableRh() || $user->isRh());

        if ($user && ! $peutVoirTableauRh) {
            $tableauStructure = app(StructureTableau::class);
            $structures = $tableauStructure->structuresDuResponsable($user);
            if ($structures !== []) {
                $tableau = $tableauStructure->pourStructure($structures[0], $user, (int) $request->input('annee', now()->year));

                if ($tableau !== null) {
                    return Inertia::render('DashboardStructure', [
                        'tableau' => $tableau,
                        'peutVoirTableauRh' => false,
                    ]);
                }
            }
        }

        if ($peutVoirTableauRh) {
            return Inertia::render('DashboardRh', [
                'tableau' => app(TableauBordRh::class)->donnees($user, $request),
                'structurePersonnelle' => null,
            ]);
        }

        if ($user && $this->estCollaborateur($user)) {
            $user->profilCollaborateurAssocie();

            return Inertia::render('DashboardStaff', [
                'tableau' => $this->tableauCollaborateur($user),
            ]);
        }

        // Construire la requête de base pour les habilitations selon le rôle
        $query = Habilitation::query();
        
        // Distinguer super admin et admin normal
        $isSuperAdmin = $user && $user->isSuperAdmin();
        $isAdmin = $user && $user->isAdmin();
        $currentFilialeId = FilialeHelper::getCurrentFilialeId();
        
        // Super admin voit tous les environnements - pas de filtre
        if ($isSuperAdmin) {
            // Pas de restriction pour le super admin - il voit tout
        }
        // Admin / RH : toutes les habilitations de leur filiale (scope appliqué ci-dessous).
        // Prioritaire sur la file IT, sinon un admin du département IT ne voit pas les demandes en cours.
        elseif ($user && ($user->isAdmin() || $user->isRh())) {
            // Pas de filtre métier supplémentaire
        }
        // Exécuteur IT : file d'attente ou dossiers assignés
        elseif ($user && $user->isExecuteurIt()) {
            $query->where(function($q) use ($user) {
                $q->where('executor_it_id', $user->id)
                  ->orWhere(function($q2) {
                      $q2->where('status', 'approved')->whereNull('executor_it_id');
                  });
            });
        }
        // Contrôle : file d'attente ou dossiers validés par l'utilisateur
        elseif ($user && $user->isControle()) {
            $query->where(function($q) use ($user) {
                $q->where('status', 'pending_control')
                  ->orWhere('validator_control_id', $user->id);
            });
        }
        // Métier : périmètre personnel / hiérarchie (hors rôles fonctionnels ci-dessus)
        elseif ($profil) {
            $subordonnesIds = $profil->subordonnes()->pluck('id')->toArray();
            $subordonnesIds[] = $profil->id; // Inclure aussi le profil lui-même

            // Récupérer les profils dont l'utilisateur est N+1 ou N+2
            $profilsNPlus1 = Profil::where('n_plus_1_id', $profil->id)->pluck('id')->toArray();
            $profilsNPlus2 = Profil::where('n_plus_2_id', $profil->id)->pluck('id')->toArray();

            $query->where(function($q) use ($user, $profil, $subordonnesIds, $profilsNPlus1, $profilsNPlus2) {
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
        else {
            $query->where('id', 0); // Aucune habilitation
        }

        if ($user && ! $user->isSuperAdmin()) {
            $user->applyHabilitationFilialeScope($query);
        }

        // Statistiques générales des habilitations (filtrées selon le rôle)
        $statsHabilitations = [
            'total' => (clone $query)->count(),
            'draft' => (clone $query)->where('status', 'draft')->count(),
            'pending_n1' => (clone $query)->where('status', 'pending_n1')->count(),
            'pending_n2' => (clone $query)->where('status', 'pending_n2')->count(),
            'pending_control' => (clone $query)->where('status', 'pending_control')->count(),
            'approved' => (clone $query)->where('status', 'approved')->count(),
            'in_progress' => (clone $query)->where('status', 'in_progress')->count(),
            'completed' => (clone $query)->where('status', 'completed')->count(),
            'rejected' => (clone $query)->where('status', 'rejected')->count(),
        ];

        // Statistiques des profils (selon le rôle)
        $profilQuery = Profil::query();
        if ($user) {
            $user->applyProfilVisibilityScope($profilQuery);
        } else {
            $profilQuery->whereRaw('0 = 1');
        }

        $statsProfils = [
            'total' => (clone $profilQuery)->count(),
            'actifs' => (clone $profilQuery)->where('statut', 'actif')->count(),
            'inactifs' => (clone $profilQuery)->where('statut', 'inactif')->count(),
        ];

        // Statistiques des applications (filtrées par filiale si définie)
        $applicationQuery = Application::where('actif', true);
        if ($user) {
            $user->applyFilialeScopeToQuery($applicationQuery);
        }

        $statsApplications = [
            'total' => $applicationQuery->count(),
        ];

        // Habilitations récentes (10 dernières, filtrées selon le rôle)
        $recentHabilitations = (clone $query)
            ->with(['requester', 'beneficiary'])
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        // Actions en attente selon le rôle de l'utilisateur
        $actionsEnAttente = [];

        if ($user) {
            // Pour N+1 : habilitations en attente de validation N+1
            if ($profil) {
                $habilitationsN1 = Habilitation::whereHas('requester', function($q) use ($profil, $currentFilialeId, $isSuperAdmin, $isAdmin, $user) {
                    $q->where('n_plus_1_id', $profil->id);
                    if (!$isSuperAdmin) {
                        if ($isAdmin && $user) {
                            $userFilialesIds = $user->filiales()->get()->pluck('id')->toArray();
                            if (!empty($userFilialesIds)) {
                                $q->whereIn('filiale_id', $userFilialesIds);
                            } else {
                                $q->where('id', 0); // Aucune filiale assignée
                            }
                        } elseif ($currentFilialeId) {
                            $q->where('filiale_id', $currentFilialeId);
                        }
                    }
                })
                ->where('status', 'pending_n1')
                ->with(['requester', 'beneficiary'])
                ->count();
                
                if ($habilitationsN1 > 0) {
                    $actionsEnAttente[] = [
                        'type' => 'validation_n1',
                        'label' => 'Habilitations en attente de validation N+1',
                        'count' => $habilitationsN1,
                        'url' => route('habilitations.index', ['filter' => 'encours']),
                    ];
                }
            }

            // Pour N+2 : habilitations en attente de validation N+2
            if ($profil) {
                $habilitationsN2 = Habilitation::whereHas('requester', function($q) use ($profil, $currentFilialeId, $isSuperAdmin, $isAdmin, $user) {
                    $q->where('n_plus_2_id', $profil->id);
                    if (!$isSuperAdmin) {
                        if ($isAdmin && $user) {
                            $userFilialesIds = $user->filiales()->get()->pluck('id')->toArray();
                            if (!empty($userFilialesIds)) {
                                $q->whereIn('filiale_id', $userFilialesIds);
                            } else {
                                $q->where('id', 0); // Aucune filiale assignée
                            }
                        } elseif ($currentFilialeId) {
                            $q->where('filiale_id', $currentFilialeId);
                        }
                    }
                })
                ->where('status', 'pending_n2')
                ->with(['requester', 'beneficiary'])
                ->count();
                
                if ($habilitationsN2 > 0) {
                    $actionsEnAttente[] = [
                        'type' => 'validation_n2',
                        'label' => 'Habilitations en attente de validation N+2',
                        'count' => $habilitationsN2,
                        'url' => route('habilitations.index', ['filter' => 'encours']),
                    ];
                }
            }

            // Pour Contrôle : habilitations en attente de contrôle
            if ($user->isControle()) {
                $habilitationsControlQuery = Habilitation::where('status', 'pending_control');
                if (!$isSuperAdmin) {
                    if ($isAdmin && $user) {
                        $userFilialesIds = $user->filiales()->get()->pluck('id')->toArray();
                        if (!empty($userFilialesIds)) {
                            $habilitationsControlQuery->where(function($q) use ($userFilialesIds) {
                                $q->whereHas('requester', function($subQ) use ($userFilialesIds) {
                                    $subQ->whereIn('filiale_id', $userFilialesIds);
                                })->orWhereHas('beneficiary', function($subQ) use ($userFilialesIds) {
                                    $subQ->whereIn('filiale_id', $userFilialesIds);
                                });
                            });
                        } else {
                            $habilitationsControlQuery->where('id', 0); // Aucune filiale assignée
                        }
                    } elseif ($currentFilialeId) {
                        $habilitationsControlQuery->where(function($q) use ($currentFilialeId) {
                            $q->whereHas('requester', function($subQ) use ($currentFilialeId) {
                                $subQ->where('filiale_id', $currentFilialeId);
                            })->orWhereHas('beneficiary', function($subQ) use ($currentFilialeId) {
                                $subQ->where('filiale_id', $currentFilialeId);
                            });
                        });
                    }
                }
                $habilitationsControl = $habilitationsControlQuery->count();
                
                if ($habilitationsControl > 0) {
                    $actionsEnAttente[] = [
                        'type' => 'validation_control',
                        'label' => 'Habilitations en attente de contrôle permanent',
                        'count' => $habilitationsControl,
                        'url' => route('habilitations.index', ['filter' => 'encours']),
                    ];
                }
            }

            // Pour Exécuteur IT : habilitations approuvées en attente de prise en charge
            if ($user->isExecuteurIt()) {
                $habilitationsITQuery = Habilitation::where('status', 'approved');
                if (!$isSuperAdmin) {
                    if ($isAdmin && $user) {
                        $userFilialesIds = $user->filiales()->get()->pluck('id')->toArray();
                        if (!empty($userFilialesIds)) {
                            $habilitationsITQuery->where(function($q) use ($userFilialesIds) {
                                $q->whereHas('requester', function($subQ) use ($userFilialesIds) {
                                    $subQ->whereIn('filiale_id', $userFilialesIds);
                                })->orWhereHas('beneficiary', function($subQ) use ($userFilialesIds) {
                                    $subQ->whereIn('filiale_id', $userFilialesIds);
                                });
                            });
                        } else {
                            $habilitationsITQuery->where('id', 0); // Aucune filiale assignée
                        }
                    } elseif ($currentFilialeId) {
                        $habilitationsITQuery->where(function($q) use ($currentFilialeId) {
                            $q->whereHas('requester', function($subQ) use ($currentFilialeId) {
                                $subQ->where('filiale_id', $currentFilialeId);
                            })->orWhereHas('beneficiary', function($subQ) use ($currentFilialeId) {
                                $subQ->where('filiale_id', $currentFilialeId);
                            });
                        });
                    }
                }
                $habilitationsIT = $habilitationsITQuery->count();
                
                if ($habilitationsIT > 0) {
                    $actionsEnAttente[] = [
                        'type' => 'execution_it',
                        'label' => 'Habilitations approuvées en attente d\'exécution IT',
                        'count' => $habilitationsIT,
                        'url' => route('habilitations.espace-it', ['filter' => 'approuvees']),
                    ];
                }
            }

            if ($user->isExecuteurIt() || $user->isAdmin() || $user->isRh()) {
                $enAttentePointage = Profil::query()
                    ->where('pointage_statut', Profil::POINTAGE_EN_ATTENTE)
                    ->count();

                if ($enAttentePointage > 0) {
                    $actionsEnAttente[] = [
                        'type' => 'pointage_staff',
                        'label' => 'Staff en attente de pointage',
                        'count' => $enAttentePointage,
                        'url' => route('profils.pointage'),
                    ];
                }
            }
        }

        // Répartition des habilitations par type de demande (filtrées selon le rôle)
        $repartitionParType = [
            'Creation' => (clone $query)->where('request_type', 'Creation')->count(),
            'Modification' => (clone $query)->where('request_type', 'Modification')->count(),
            'Desactivation' => (clone $query)->where('request_type', 'Desactivation')->count(),
            'Suppression' => (clone $query)->where('request_type', 'Suppression')->count(),
        ];

        // Habilitations par mois (6 derniers mois, filtrées selon le rôle)
        // Compatible avec MySQL et SQLite
        $driver = \DB::connection()->getDriverName();
        $moisQuery = (clone $query)->where('created_at', '>=', now()->subMonths(6));
        
        if ($driver === 'sqlite') {
            $habilitationsParMois = $moisQuery
                ->selectRaw('strftime("%Y-%m", created_at) as mois, COUNT(*) as total')
                ->groupBy('mois')
                ->orderBy('mois', 'asc')
                ->get()
                ->mapWithKeys(function($item) {
                    return [$item->mois => $item->total];
                });
        } else {
            // MySQL, PostgreSQL, etc.
            $habilitationsParMois = $moisQuery
                ->selectRaw('DATE_FORMAT(created_at, "%Y-%m") as mois, COUNT(*) as total')
                ->groupBy('mois')
                ->orderBy('mois', 'asc')
                ->get()
                ->mapWithKeys(function($item) {
                    return [$item->mois => $item->total];
                });
        }

        return Inertia::render('Dashboard', [
            'statsHabilitations' => $statsHabilitations,
            'statsProfils' => $statsProfils,
            'statsApplications' => $statsApplications,
            'recentHabilitations' => $recentHabilitations,
            'actionsEnAttente' => $actionsEnAttente,
            'repartitionParType' => $repartitionParType,
            'habilitationsParMois' => $habilitationsParMois,
            'userRole' => $this->getUserRole($user),
        ]);
    }

    private function estCollaborateur(User $user): bool
    {
        return ! $user->isAdmin()
            && ! $user->isRh()
            && ! $user->isResponsableRh()
            && ! $user->isControle()
            && ! $user->isExecuteurIt()
            && ! $user->isConformite()
            && ! $user->isFinance()
            && ! $user->isDga()
            && ! $user->isMd()
            && ! $user->isLogistique()
            && ! $user->isFacilities();
    }

    /**
     * @return array<string, mixed>
     */
    private function tableauCollaborateur(User $user): array
    {
        $profil = $user->profil;
        $query = Habilitation::query();

        if ($profil) {
            $profilsVisibles = $profil->subordonnes()->pluck('id')->push($profil->id)->all();
            $profilsNPlus1 = Profil::query()->where('n_plus_1_id', $profil->id)->pluck('id')->all();
            $profilsNPlus2 = Profil::query()->where('n_plus_2_id', $profil->id)->pluck('id')->all();

            $query->where(function ($q) use ($user, $profilsVisibles, $profilsNPlus1, $profilsNPlus2) {
                $q->whereIn('requester_profile_id', $profilsVisibles)
                    ->orWhereIn('beneficiary_profile_id', $profilsVisibles)
                    ->orWhere('validator_n1_id', $user->id)
                    ->orWhere('validator_n2_id', $user->id)
                    ->orWhere(function ($subQ) use ($profilsNPlus1) {
                        $subQ->whereIn('requester_profile_id', $profilsNPlus1)
                            ->where('status', 'pending_n1');
                    })
                    ->orWhere(function ($subQ) use ($profilsNPlus2) {
                        $subQ->whereIn('requester_profile_id', $profilsNPlus2)
                            ->where('status', 'pending_n2');
                    });
            });
        } else {
            $query->whereRaw('0 = 1');
        }

        $user->applyHabilitationFilialeScope($query);

        $enCours = (clone $query)->whereIn('status', [
            'pending_n1',
            'pending_n2',
            'pending_control',
            'approved',
            'in_progress',
        ])->count();

        $recentes = (clone $query)
            ->with(['requester:id,nom,prenom', 'beneficiary:id,nom,prenom'])
            ->orderByDesc('created_at')
            ->limit(5)
            ->get()
            ->map(function (Habilitation $habilitation) {
                return [
                    'id' => $habilitation->id,
                    'href' => '/habilitations/'.$habilitation->id,
                    'type' => $this->libelleTypeHabilitation($habilitation->request_type),
                    'statut' => $this->libelleStatutHabilitation($habilitation->status),
                    'beneficiaire' => $this->nomPersonne($habilitation->beneficiary),
                    'demandeur' => $this->nomPersonne($habilitation->requester),
                    'date' => $habilitation->created_at?->isoFormat('D MMM YYYY'),
                ];
            })
            ->values();

        $actions = [];
        if ($profil) {
            $n1 = Habilitation::query()
                ->where('status', 'pending_n1')
                ->whereHas('requester', fn ($q) => $q->where('n_plus_1_id', $profil->id))
                ->count();
            if ($n1 > 0) {
                $actions[] = [
                    'libelle' => 'Habilitations à valider comme N+1',
                    'compte' => $n1,
                    'href' => '/habilitations?filter=encours',
                ];
            }
            $n2 = Habilitation::query()
                ->where('status', 'pending_n2')
                ->whereHas('requester', fn ($q) => $q->where('n_plus_2_id', $profil->id))
                ->count();
            if ($n2 > 0) {
                $actions[] = [
                    'libelle' => 'Habilitations à valider comme N+2',
                    'compte' => $n2,
                    'href' => '/habilitations?filter=encours',
                ];
            }
        }

        $documents = [
            'total' => 0,
            'en_attente' => 0,
            'valides' => 0,
            'refuses' => 0,
            'href' => $profil ? '/profils/'.$profil->id : null,
        ];

        if ($profil) {
            $docs = $profil->documentsAnnexes();
            $documents['total'] = (clone $docs)->count();
            $documents['en_attente'] = (clone $docs)->where('statut', ProfilDocument::STATUT_EN_ATTENTE)->count();
            $documents['valides'] = (clone $docs)->where('statut', ProfilDocument::STATUT_VALIDE)->count();
            $documents['refuses'] = (clone $docs)->where('statut', ProfilDocument::STATUT_REFUSE)->count();
        }

        $raccourcis = array_values(array_filter([
            $profil ? [
                'cle' => 'fiche',
                'titre' => 'Ma fiche',
                'sous_titre' => 'Identité, parcours et dossier',
                'href' => '/profils/'.$profil->id,
            ] : null,
            $profil ? [
                'cle' => 'documents',
                'titre' => 'Documents',
                'sous_titre' => $documents['en_attente'] > 0
                    ? $documents['en_attente'].' en attente RH'
                    : 'Déclarer un document administratif',
                'href' => '/profils/'.$profil->id,
                'badge' => $documents['en_attente'] > 0 ? $documents['en_attente'] : null,
            ] : null,
            [
                'cle' => 'habilitations',
                'titre' => 'Habilitations',
                'sous_titre' => $enCours > 0 ? $enCours.' en cours' : 'Créer ou suivre une demande',
                'href' => '/habilitations',
                'badge' => $enCours > 0 ? $enCours : null,
            ],
            [
                'cle' => 'avances',
                'titre' => 'Avances',
                'sous_titre' => 'Mes demandes d’avance sur salaire',
                'href' => '/avances-salaire',
            ],
            [
                'cle' => 'missions',
                'titre' => 'Missions',
                'sous_titre' => 'Ordres de mission et déplacements',
                'href' => '/missions',
            ],
        ]));

        return [
            'titre' => 'Tableau de bord',
            'fiche' => $profil ? $this->resumeFiche($profil) : null,
            'habilitations' => [
                'total' => (clone $query)->count(),
                'en_cours' => $enCours,
                'terminees' => (clone $query)->where('status', 'completed')->count(),
            ],
            'documents' => $documents,
            'recentes' => $recentes,
            'actions' => $actions,
            'raccourcis' => $raccourcis,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function resumeFiche(Profil $profil): array
    {
        $debut = $profil->date_embauche ?? $profil->date_entree;
        $direction = trim((string) $profil->direction);
        $departement = trim((string) $profil->departement);

        return [
            'id' => $profil->id,
            'href' => '/profils/'.$profil->id,
            'prenom' => $profil->prenom,
            'nom' => $profil->nom,
            'fonction' => filled($profil->fonction) ? $profil->fonction : 'Non renseignée',
            'matricule' => $profil->matricule,
            'entite' => filled($profil->entite) ? $profil->entite : ($profil->filiale?->nom ?: 'Non renseignée'),
            'direction' => $direction !== '' ? $direction : 'Non renseignée',
            'departement' => $departement !== '' && strcasecmp($departement, $direction) !== 0 ? $departement : null,
            'site' => filled($profil->site) ? $profil->site : 'Non renseigné',
            'contrat' => filled($profil->type_contrat) ? $profil->type_contrat : 'Non renseigné',
            'entree' => $profil->date_entree?->isoFormat('D MMM YYYY') ?? 'Non renseignée',
            'anciennete' => $debut ? Profil::formatAnciennete($debut) : 'Non renseignée',
            'statut' => $this->libellePresence($profil),
            'photo' => filled($profil->photo_identite_chemin),
        ];
    }

    private function libellePresence(Profil $profil): string
    {
        if ($profil->pointage_statut === Profil::POINTAGE_EN_ATTENTE) {
            return 'En attente de pointage';
        }
        if ($profil->statut_professionnel === 'suspendu') {
            return 'Suspendu';
        }
        if ($profil->statut !== 'actif' || $profil->statut_professionnel === 'sorti') {
            return 'Sorti';
        }

        return 'En poste';
    }

    private function nomPersonne(?Profil $profil): string
    {
        $nom = trim(($profil->prenom ?? '').' '.($profil->nom ?? ''));

        return $nom !== '' ? $nom : 'Non renseigné';
    }

    private function libelleTypeHabilitation(?string $type): string
    {
        return match ($type) {
            'Creation' => 'Création',
            'Modification' => 'Modification',
            'Desactivation' => 'Désactivation',
            'Suppression' => 'Suppression',
            default => filled($type) ? $type : 'Non renseigné',
        };
    }

    private function libelleStatutHabilitation(?string $statut): string
    {
        return match ($statut) {
            'draft' => 'Brouillon',
            'pending_n1' => 'En attente N+1',
            'pending_n2' => 'En attente N+2',
            'pending_control' => 'En attente contrôle',
            'approved' => 'Approuvée',
            'in_progress' => 'En cours',
            'completed' => 'Terminée',
            'rejected' => 'Rejetée',
            default => filled($statut) ? $statut : 'Non renseigné',
        };
    }

    /**
     * Détermine le rôle principal de l'utilisateur pour l'affichage
     */
    private function getUserRole($user): string
    {
        if (!$user) {
            return 'guest';
        }

        if ($user->isAdmin()) {
            return 'admin';
        }
        if ($user->isRh()) {
            return 'rh';
        }
        if ($user->isControle()) {
            return 'controle';
        }
        if ($user->isExecuteurIt()) {
            return 'executeur_it';
        }
        
        return 'metier';
    }
}

