<?php

namespace App\Services;

use App\Models\Mission;
use App\Models\MissionLog;
use App\Models\MissionParticipant;
use App\Models\Profil;
use App\Models\User;

class MissionAccessService
{
    private const ACTIONS_VALIDATION_VALIDATEUR = [
        'approbation',
        'attribution_facilities',
        'generation_ordre_mission',
        'rejet',
        'renvoi',
    ];

    /**
     * @return array<int, int>
     */
    public function idsMissionsValideesParUtilisateur(User $user): array
    {
        return MissionLog::query()
            ->where('user_id', $user->id)
            ->whereIn('action', self::ACTIONS_VALIDATION_VALIDATEUR)
            ->distinct()
            ->pluck('mission_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    public function utilisateurAValideMission(User $user, Mission $mission): bool
    {
        return MissionLog::query()
            ->where('mission_id', $mission->id)
            ->where('user_id', $user->id)
            ->whereIn('action', self::ACTIONS_VALIDATION_VALIDATEUR)
            ->exists();
    }

    /**
     * Missions validées par l'utilisateur qui ne sont plus à son étape (hors renvois actifs).
     *
     * @return array<int, int>
     */
    public function idsMissionsHistoriqueValideesParUtilisateur(User $user): array
    {
        $ids = $this->idsMissionsValideesParUtilisateur($user);
        if ($ids === []) {
            return [];
        }

        return Mission::query()
            ->whereIn('id', $ids)
            ->get()
            ->filter(fn (Mission $mission) => ! $this->peutTraiterEtapeCourante($user, $mission))
            ->pluck('id')
            ->map(fn ($id) => (int) $id)
            ->values()
            ->all();
    }

    public function appliquerFiltreBrouillonsDemandeur($query, User $user): void
    {
        $query->where(function ($q) use ($user) {
            $q->where(function ($inner) {
                $inner->where('status', '!=', 'brouillon')
                    ->where('current_step', '!=', Mission::STEP_BROUILLON);
            })->orWhere('demandeur_id', $user->id);
        });
    }

    public function utilisateurAVisibiliteMissionsComplete(User $user): bool
    {
        return $user->isAudit();
    }

    /**
     * @param  \Illuminate\Database\Eloquent\Builder<\App\Models\Mission>  $query
     */
    public function appliquerFiltreMissionsVisiblesUtilisateur($query, User $user, bool $inclureMissionsValidees = true): void
    {
        $this->appliquerFiltreBrouillonsDemandeur($query, $user);

        if ($this->utilisateurAVisibiliteMissionsComplete($user)) {
            return;
        }

        $profilId = $this->trouverProfilPourUser($user)?->id;
        $idsValidees = $inclureMissionsValidees ? $this->idsMissionsValideesParUtilisateur($user) : [];

        $query->where(function ($inner) use ($user, $profilId, $idsValidees) {
            $inner->where('demandeur_id', $user->id)
                ->orWhere(function ($q) use ($user) {
                    $q->where('status', '!=', 'brouillon')
                        ->where('current_step', '!=', Mission::STEP_BROUILLON)
                        ->whereHas('participants', fn ($pq) => $pq->where('users.id', $user->id));
                });
            if ($profilId) {
                $inner->orWhere(function ($q) use ($profilId) {
                    $q->where('status', '!=', 'brouillon')
                        ->where('current_step', '!=', Mission::STEP_BROUILLON)
                        ->whereHas(
                            'missionParticipants',
                            fn ($mq) => $mq->where('profil_id', $profilId)->where('role_dans_mission', 'missionnaire'),
                        );
                });
            }
            if ($user->isMd()) {
                $inner->orWhere(function ($q) {
                    $q->where('current_step', Mission::STEP_ATTENTE_MD)
                        ->where('status', 'en_cours');
                });
            }
            if ($user->isDga()) {
                $inner->orWhere(function ($q) use ($user) {
                    $this->contraindreMissionsEnAttenteValidationDga($q, $user);
                });
            }
            $inner->orWhere(function ($q) use ($user, $profilId) {
                $q->where('current_step', Mission::STEP_ATTENTE_N1)
                    ->where('status', 'en_cours')
                    ->where(function ($n1) use ($user, $profilId) {
                        $n1->where('n2_beneficiaire_id', $user->id)
                            ->orWhereHas('demandeur', fn ($dq) => $dq->where('manager_id', $user->id));
                        if ($profilId !== null) {
                            $n1->orWhereHas('demandeur', function ($dq) use ($profilId) {
                                $dq->whereHas('profil', fn ($pq) => $pq->where('n_plus_1_id', $profilId));
                            });
                        }
                    });
            });
            if ($user->isLogistique()) {
                $inner->orWhere(function ($q) {
                    $q->where('current_step', Mission::STEP_ATTENTE_FACILITIES)
                        ->where('status', 'en_cours');
                });
            }
            if ($this->peutSignerRrh($user)) {
                $inner->orWhere(function ($q) {
                    $q->where('current_step', Mission::STEP_ATTENTE_SIGNATURE_RRH)
                        ->where('status', 'en_cours');
                });
            }
            if ($this->peutValiderRh($user)) {
                $inner->orWhere(function ($q) {
                    $q->whereIn('current_step', [Mission::STEP_ATTENTE_RH, 'ATTENTE_RH_LOGISTIQUE'])
                        ->where('status', 'en_cours');
                });
            }
            if ($user->isFinance()) {
                $inner->orWhere(function ($q) use ($user) {
                    $q->where(function ($finance) use ($user) {
                        $finance->where('current_step', Mission::STEP_ATTENTE_FINANCE)
                            ->orWhere('finance_logistique_validee_par', $user->id);
                    });
                });
            }
            if ($idsValidees !== []) {
                $inner->orWhereIn('id', $idsValidees);
            }
        });
    }

    public function missionVisiblePourUtilisateur(User $user, Mission $mission, bool $inclureHistoriqueValidees = true): bool
    {
        if ($this->utilisateurAVisibiliteMissionsComplete($user)) {
            return true;
        }

        if ($mission->status === 'brouillon' || $mission->current_step === Mission::STEP_BROUILLON) {
            return $this->estDemandeur($user, $mission);
        }

        if ($this->estDemandeur($user, $mission)) {
            return true;
        }

        if ($this->estParticipant($user, $mission)) {
            return true;
        }

        $profilId = $this->trouverProfilPourUser($user)?->id;
        if ($profilId !== null) {
            $mission->loadMissing('missionParticipants');
            $estMissionnaireProfil = $mission->missionParticipants
                ->where('profil_id', $profilId)
                ->where('role_dans_mission', 'missionnaire')
                ->isNotEmpty();
            if ($estMissionnaireProfil) {
                return true;
            }
        }

        if ($this->peutTraiterEtapeCourante($user, $mission)) {
            return true;
        }

        if ($user->isDga() && $mission->status === 'en_cours') {
            $eligibleDga = Mission::query()
                ->whereKey($mission->id)
                ->where(function ($q) use ($user) {
                    $this->contraindreMissionsEnAttenteValidationDga($q, $user);
                })
                ->exists();
            if ($eligibleDga) {
                return true;
            }
        }

        if ($this->peutValiderLogistiqueFinance($user, $mission)) {
            return true;
        }

        if ($user->isFinance()
            && $mission->finance_logistique_validee_at !== null
            && (int) $mission->finance_logistique_validee_par === $user->id) {
            return true;
        }

        if ($user->isResponsableRh()
            && in_array($mission->current_step, [Mission::STEP_ATTENTE_SIGNATURE_RRH, Mission::STEP_VALIDEE], true)) {
            return true;
        }

        if ($this->peutValiderRh($user) && $mission->current_step === Mission::STEP_ATTENTE_SIGNATURE_RRH) {
            return true;
        }

        if ($inclureHistoriqueValidees && $this->utilisateurAValideMission($user, $mission)) {
            return true;
        }

        return false;
    }

    public function determinerEtatListeValidation(Mission $mission, User $user): string
    {
        if ($this->peutTraiterEtapeCourante($user, $mission)) {
            $dernierLog = $mission->relationLoaded('logs')
                ? $mission->logs->sortByDesc('created_at')->first()
                : MissionLog::query()->where('mission_id', $mission->id)->latest()->first();

            if ($dernierLog?->action === 'renvoi') {
                return 'renvoyee';
            }

            return 'a_traiter';
        }

        if ($mission->current_step === Mission::STEP_CLOTUREE) {
            return 'cloturee';
        }

        return 'traitee';
    }

    public function appliquerEnrichissementListeValidation($paginator, User $user): void
    {
        $paginator->getCollection()->transform(function (Mission $mission) use ($user) {
            $mission->setAttribute('validation_etat', $this->determinerEtatListeValidation($mission, $user));
            $mission->setAttribute('etape_libelle', $this->libelleEtapeMission($mission));

            return $mission;
        });
    }

    public function peutTraiterEtapeCourante(User $user, Mission $mission): bool
    {
        return match ($mission->current_step) {
            Mission::STEP_ATTENTE_N1 => $this->estN1Validateur($user, $mission),
            Mission::STEP_ATTENTE_DGA => $user->isDga(),
            Mission::STEP_ATTENTE_MD => $user->isMd(),
            Mission::STEP_ATTENTE_RH, 'ATTENTE_RH_LOGISTIQUE' => $this->peutValiderRh($user),
            Mission::STEP_ATTENTE_FACILITIES => $user->isLogistique(),
            Mission::STEP_ATTENTE_SIGNATURE_RRH => $user->isResponsableRh(),
            Mission::STEP_ATTENTE_FINANCE => $user->isFinance(),
            Mission::STEP_ATTENTE_RAPPORT => $this->estMissionnaire($user, $mission),
            Mission::STEP_ATTENTE_VALIDATION_RAPPORT => $this->estDemandeur($user, $mission),
            default => false,
        };
    }

    public function peutValiderRh(User $user): bool
    {
        return $user->isRh();
    }

    public function peutSignerRrh(User $user): bool
    {
        return $user->isResponsableRh();
    }

    public function estDemandeur(User $user, Mission $mission): bool
    {
        return $mission->demandeur_id === $user->id;
    }

    public function estN1Validateur(User $user, Mission $mission): bool
    {
        if ($mission->n2_beneficiaire_id === $user->id) {
            return true;
        }

        $mission->loadMissing('demandeur');
        $demandeur = $mission->demandeur;

        if ($demandeur === null) {
            return false;
        }

        if ($demandeur->manager_id === $user->id) {
            return true;
        }

        $profilValidateur = $this->trouverProfilPourUser($user);
        $profilDemandeur = $this->trouverProfilPourUser($demandeur);

        if ($profilValidateur !== null && $profilDemandeur?->n_plus_1_id === $profilValidateur->id) {
            return true;
        }

        return $this->resoudreN1ValidateurId($demandeur) === $user->id;
    }

    public function resoudreN1ValidateurId(User $demandeur): ?int
    {
        $profil = $this->trouverProfilPourUser($demandeur);
        if ($profil?->n_plus_1_id) {
            $n1Profil = Profil::query()->find($profil->n_plus_1_id);
            $n1UserId = $n1Profil ? $this->trouverUserPourProfil($n1Profil)?->id : null;
            if ($n1UserId !== null) {
                return $n1UserId;
            }
        }

        if ($demandeur->manager_id) {
            return (int) $demandeur->manager_id;
        }

        return null;
    }

    /**
     * Missions en attente de validation DGA (N+1 combiné et/ou étape DGA).
     *
     * @param  \Illuminate\Database\Eloquent\Builder<\App\Models\Mission>  $query
     */
    public function contraindreMissionsEnAttenteValidationDga($query, User $user): void
    {
        $dgaProfilId = $this->trouverProfilPourUser($user)?->id;

        $query->where('status', 'en_cours')
            ->where(function ($q) use ($user, $dgaProfilId) {
                $q->where(function ($q2) use ($user, $dgaProfilId) {
                    $q2->where('current_step', Mission::STEP_ATTENTE_N1)
                        ->where(function ($q3) use ($user, $dgaProfilId) {
                            $q3->where('n2_beneficiaire_id', $user->id);
                            if ($dgaProfilId !== null) {
                                $q3->orWhereHas('demandeur', function ($dq) use ($dgaProfilId) {
                                    $dq->whereHas('profil', fn ($pq) => $pq->where('n_plus_1_id', $dgaProfilId));
                                });
                            }
                        });
                })->orWhere('current_step', Mission::STEP_ATTENTE_DGA);
            });
    }

    public function estMissionnaire(User $user, Mission $mission): bool
    {
        $profil = $this->trouverProfilPourUser($user);

        return MissionParticipant::query()
            ->where('mission_id', $mission->id)
            ->where('role_dans_mission', 'missionnaire')
            ->where(function ($q) use ($user, $profil) {
                $q->where('user_id', $user->id);
                if ($profil !== null) {
                    $q->orWhere('profil_id', $profil->id);
                }
            })
            ->exists();
    }

    public function estParticipant(User $user, Mission $mission): bool
    {
        if ($mission->participants()->where('users.id', $user->id)->exists()) {
            return true;
        }

        $profil = $this->trouverProfilPourUser($user);
        if ($profil === null) {
            return false;
        }

        return MissionParticipant::query()
            ->where('mission_id', $mission->id)
            ->where('profil_id', $profil->id)
            ->where('role_dans_mission', 'missionnaire')
            ->exists();
    }

    public function libelleEtapeMission(Mission $mission): string
    {
        return match ($mission->current_step) {
            Mission::STEP_BROUILLON => 'Brouillon',
            Mission::STEP_ATTENTE_N1 => 'En attente de validation N+1',
            Mission::STEP_ATTENTE_DGA => 'En attente de validation DGA',
            Mission::STEP_ATTENTE_MD => 'En attente de signature DG',
            Mission::STEP_ATTENTE_FACILITIES => 'En attente de traitement Facilities',
            Mission::STEP_ATTENTE_RH, 'ATTENTE_RH_LOGISTIQUE' => 'En attente de validation RH',
            Mission::STEP_ATTENTE_SIGNATURE_RRH => 'En attente de signature Responsable RH',
            Mission::STEP_VALIDEE => 'Validée — ordres de mission signés',
            Mission::STEP_ATTENTE_FINANCE => 'En attente de validation Finance (dépenses logistiques)',
            Mission::STEP_ATTENTE_RAPPORT => 'En attente du rapport de mission signé',
            Mission::STEP_ATTENTE_VALIDATION_RAPPORT => 'En attente de validation du rapport par le demandeur',
            Mission::STEP_CLOTUREE => 'Mission clôturée officiellement',
            default => $mission->current_step,
        };
    }

    public function trouverProfilPourUser(User $user): ?Profil
    {
        $user->profilCollaborateurAssocie();

        return $user->profil;
    }

    public function trouverUserPourProfil(Profil $profil): ?User
    {
        $email = strtolower(trim((string) $profil->email));
        if ($email === '') {
            return null;
        }

        return User::query()
            ->whereRaw('LOWER(TRIM(email)) = ?', [$email])
            ->first();
    }

    public function missionEligibleValidationFinanceLogistique(Mission $mission): bool
    {
        return $mission->current_step === Mission::STEP_ATTENTE_FINANCE
            && $mission->total_logistique !== null
            && (float) $mission->total_logistique > 0
            && $mission->finance_logistique_validee_at === null;
    }

    public function peutValiderLogistiqueFinance(User $user, Mission $mission): bool
    {
        return $user->isFinance()
            && $this->missionEligibleValidationFinanceLogistique($mission);
    }
}
