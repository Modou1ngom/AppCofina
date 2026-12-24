<?php

namespace App\Services;

use App\Models\Habilitation;
use App\Models\Profil;
use App\Models\User;
use App\Support\StructureTableau;
use Illuminate\Support\Facades\Auth;

class HabilitationAccessService
{
    /**
     * Filiales gérées pour les listes de bénéficiaires (user_filiale + filiale du profil).
     *
     * @return list<int>
     */
    public function managedFilialeIdsForHabilitation(User $user, ?Profil $profil): array
    {
        return $user->allowedFilialeIds() ?? [];
    }

    /**
     * Le demandeur peut-il choisir ce bénéficiaire (département ou périmètre filiale pour admin/RH) ?
     */
    public function requesterCanSelectBeneficiary(User $user, Profil $requester, Profil $beneficiary): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }
        if (($user->isAdmin() && !$user->isSuperAdmin()) || $user->isRh()) {
            $ids = $this->managedFilialeIdsForHabilitation($user, $requester);
            if ($ids === []) {
                return false;
            }

            return $beneficiary->filiale_id !== null
                && in_array((int) $beneficiary->filiale_id, $ids, true);
        }
        $ids = app(StructureTableau::class)->idsActifsDuMemeDepartement($requester);
        if ($ids !== []) {
            return in_array((int) $beneficiary->id, $ids, true);
        }
        if (!$requester->departement) {
            return false;
        }

        return $beneficiary->departement === $requester->departement;
    }

    /**
     * Bénéficiaires proposés : filiale pour admin/RH, département de structure sinon.
     *
     * @return \Illuminate\Support\Collection<int, Profil>
     */
    public function profilsBeneficiaires(User $user, Profil $profil)
    {
        $query = Profil::query()->where('statut', 'actif');

        if ($user->isSuperAdmin()) {
            // Tous les profils actifs
        } elseif ($user->isAdmin() || $user->isRh()) {
            $filiales = $this->managedFilialeIdsForHabilitation($user, $profil);
            if ($filiales === []) {
                $query->whereRaw('0 = 1');
            } else {
                $query->whereIn('filiale_id', $filiales)->whereNotNull('filiale_id');
            }
        } else {
            $ids = app(StructureTableau::class)->idsActifsDuMemeDepartement($profil);
            if ($ids !== []) {
                $query->whereIn('id', $ids);
            } elseif (filled($profil->departement)) {
                $query->where('departement', $profil->departement);
            } else {
                $query->whereRaw('0 = 1');
            }
        }

        return $query->orderBy('nom')
            ->orderBy('prenom')
            ->get(['id', 'nom', 'prenom', 'matricule', 'fonction', 'departement', 'email', 'telephone', 'site']);
    }

    public function peutCreerDemande(User $user, Profil $profil): bool
    {
        if ($user->isSuperAdmin() || $user->isAdmin() || $user->isRh()) {
            return $user->isSuperAdmin() || $this->managedFilialeIdsForHabilitation($user, $profil) !== [];
        }

        return app(StructureTableau::class)->departementDuProfil($profil) !== null
            || filled($profil->departement);
    }

    /**
     * Demandes en attente de validation hiérarchique pour les N-1 du profil.
     * Le contrôle a aussi cette responsabilité, en plus de la file « contrôle permanent ».
     */
    public function ajouterDemandesDesNMoinsUn($query, ?Profil $profil): void
    {
        if ($profil === null) {
            return;
        }

        $n1 = Profil::query()->where('n_plus_1_id', $profil->id)->pluck('id')->all();
        $n2 = Profil::query()->where('n_plus_2_id', $profil->id)->pluck('id')->all();

        if ($n1 !== []) {
            $query->orWhere(function ($sub) use ($n1) {
                $sub->where('status', 'pending_n1')
                    ->where(function ($inner) use ($n1) {
                        $inner->whereIn('requester_profile_id', $n1)
                            ->orWhereIn('beneficiary_profile_id', $n1);
                    });
            });
        }

        if ($n2 !== []) {
            $query->orWhere(function ($sub) use ($n2) {
                $sub->where('status', 'pending_n2')
                    ->where(function ($inner) use ($n2) {
                        $inner->whereIn('requester_profile_id', $n2)
                            ->orWhereIn('beneficiary_profile_id', $n2);
                    });
            });
        }
    }

    public function estNPlus1DeLaDemande(Habilitation $habilitation, ?Profil $profil): bool
    {
        return $this->profilEstHierarchie($habilitation, $profil, 'n_plus_1_id');
    }

    public function estNPlus2DeLaDemande(Habilitation $habilitation, ?Profil $profil): bool
    {
        return $this->profilEstHierarchie($habilitation, $profil, 'n_plus_2_id');
    }

    public function profilEstHierarchie(Habilitation $habilitation, ?Profil $profil, string $colonne): bool
    {
        if ($profil === null) {
            return false;
        }

        $habilitation->loadMissing(['requester', 'beneficiary']);
        $id = (int) $profil->id;

        return (int) ($habilitation->requester?->{$colonne} ?? 0) === $id
            || (int) ($habilitation->beneficiary?->{$colonne} ?? 0) === $id;
    }

    public function autoriserConsultationHabilitation(Habilitation $habilitation): void
    {
        $user = Auth::user();
        abort_unless($user !== null && $this->peutConsulterHabilitation($user, $habilitation), 403, 'Vous n\'avez pas accès à cette demande d\'habilitation.');
    }

    public function autoriserEditionEtape2(Habilitation $habilitation, bool $pourEnregistrement): void
    {
        $user = Auth::user();
        abort_unless($user !== null, 403);

        $estAdmin = $user->isAdmin() || $user->isSuperAdmin();

        if ($pourEnregistrement && $habilitation->status !== 'draft') {
            abort(403, 'Cette étape n\'est plus accessible.');
        }

        if (! $pourEnregistrement && ! $estAdmin && $habilitation->status !== 'draft') {
            abort(403, 'Cette étape n\'est plus accessible.');
        }

        if ($estAdmin) {
            return;
        }

        $user->profilCollaborateurAssocie();
        abort_unless(
            $user->profil !== null && (int) $habilitation->requester_profile_id === (int) $user->profil->id,
            403,
            'Seul le demandeur peut compléter cette étape.',
        );
    }

    public function peutConsulterHabilitation(User $user, Habilitation $habilitation): bool
    {
        if ($user->isSuperAdmin()) {
            return true;
        }

        $habilitation->loadMissing([
            'requester:id,filiale_id,n_plus_1_id,n_plus_2_id',
            'beneficiary:id,filiale_id,n_plus_1_id,n_plus_2_id',
        ]);

        $allowed = $user->allowedFilialeIds();
        if ($allowed !== null) {
            if ($allowed === []) {
                return false;
            }

            $filialeDemandeur = $habilitation->requester?->filiale_id;
            $filialeBeneficiaire = $habilitation->beneficiary?->filiale_id;
            $dansPerimetre = ($filialeDemandeur !== null && in_array((int) $filialeDemandeur, $allowed, true))
                || ($filialeBeneficiaire !== null && in_array((int) $filialeBeneficiaire, $allowed, true));

            if (! $dansPerimetre) {
                return false;
            }
        }

        if ($user->isAdmin() || $user->isRh() || $user->isResponsableRh()) {
            return true;
        }

        $user->profilCollaborateurAssocie();
        $profil = $user->profil;

        if ($profil !== null) {
            $idsConcernes = [
                (int) $habilitation->requester_profile_id,
                (int) $habilitation->beneficiary_profile_id,
            ];
            if (in_array((int) $profil->id, $idsConcernes, true)) {
                return true;
            }

            $nPlus1 = [
                (int) ($habilitation->requester?->n_plus_1_id ?? 0),
                (int) ($habilitation->beneficiary?->n_plus_1_id ?? 0),
            ];
            $nPlus2 = [
                (int) ($habilitation->requester?->n_plus_2_id ?? 0),
                (int) ($habilitation->beneficiary?->n_plus_2_id ?? 0),
            ];
            if (in_array((int) $profil->id, $nPlus1, true) || in_array((int) $profil->id, $nPlus2, true)) {
                return true;
            }
        }

        if (in_array((int) $user->id, [
            (int) $habilitation->validator_n1_id,
            (int) $habilitation->validator_n2_id,
            (int) $habilitation->validator_control_id,
            (int) $habilitation->executor_it_id,
        ], true)) {
            return true;
        }

        if ($user->isControle() && ($habilitation->status === 'pending_control' || (int) $habilitation->validator_control_id === (int) $user->id)) {
            return true;
        }

        if ($user->isExecuteurIt() && (
            (int) $habilitation->executor_it_id === (int) $user->id
            || ($habilitation->status === 'approved' && $habilitation->executor_it_id === null)
        )) {
            return true;
        }

        return false;
    }
}
