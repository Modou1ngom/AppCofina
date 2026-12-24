<?php

namespace App\Services;

use App\Models\AvanceSalaireDemande;
use App\Models\User;

class AvanceSalaireAccessService
{
    public function canReprendre(\App\Models\User $user, AvanceSalaireDemande $demande): bool
    {
        if ($demande->statut !== AvanceSalaireDemande::STATUT_EN_ATTENTE || ! $demande->statut_avant_attente) {
            return false;
        }
        if ($demande->statut_avant_attente === AvanceSalaireDemande::STATUT_SOUMISE) {
            return $this->canRh($user) && ! $this->isDemandeInitiator($user, $demande);
        }
        if ($demande->statut_avant_attente === AvanceSalaireDemande::STATUT_EN_VALIDATION_FINANCE) {
            return $this->canAccesValidationFinance($user) && ! $this->isDemandeInitiator($user, $demande);
        }

        return false;
    }

    public function circuitFinanceRequis(AvanceSalaireDemande $demande): bool
    {
        return in_array($demande->rh_niveau_finance, ['cfo', 'md'], true)
            || $demande->finance_decided_at !== null
            || $demande->cfo_validated_at !== null
            || $demande->md_validated_at !== null;
    }

    public function signatureDisponible(AvanceSalaireDemande $demande): bool
    {
        return in_array($demande->statut, [
            AvanceSalaireDemande::STATUT_APPROUVEE,
            AvanceSalaireDemande::STATUT_EN_ATTENTE_PRISE_EN_CHARGE,
            AvanceSalaireDemande::STATUT_EN_COURS_TRAITEMENT,
            AvanceSalaireDemande::STATUT_TERMINEE,
            AvanceSalaireDemande::STATUT_REJETEE,
        ], true);
    }

    /** Tout utilisateur connecté peut consulter « Mes demandes » même sans profil lié (liste filtrée sur user_id). */
    public function peutVoirSesDemandesAvanceSansProfil(\App\Models\User $user): bool
    {
        return $user->exists;
    }

    public function isDemandeInitiator(\App\Models\User $user, AvanceSalaireDemande $demande): bool
    {
        return (int) $demande->user_id === (int) $user->id;
    }

    public function canActRhOnDemande(\App\Models\User $user, AvanceSalaireDemande $demande): bool
    {
        return $this->canRh($user)
            && $this->demandeEnFileRh($demande)
            && ! $this->isDemandeInitiator($user, $demande);
    }

    public function canActFinanceOnDemande(\App\Models\User $user, AvanceSalaireDemande $demande): bool
    {
        if (! $this->demandeEnFileFinance($demande) || $this->isDemandeInitiator($user, $demande)) {
            return false;
        }
        if ($user->isAdmin()) {
            return true;
        }
        $niveau = $demande->rh_niveau_finance;
        if ($niveau === 'md' && $demande->cfo_validated_at !== null) {
            return $user->isMd();
        }
        if ($niveau === 'md' && $demande->cfo_validated_at === null) {
            return $user->isFinance();
        }

        return $user->isFinance();
    }

    /** Accès file / pages validation finance (CFO et MD). */
    public function canAccesValidationFinance(\App\Models\User $user): bool
    {
        return $user->isAdmin() || $user->isFinance() || $user->isMd();
    }

    public function canMarquerPriseEnChargeRh(\App\Models\User $user, AvanceSalaireDemande $demande): bool
    {
        return $this->canRh($user)
            && ! $this->isDemandeInitiator($user, $demande)
            && $demande->statut === AvanceSalaireDemande::STATUT_EN_ATTENTE_PRISE_EN_CHARGE;
    }

    public function canTerminerTraitementRh(\App\Models\User $user, AvanceSalaireDemande $demande): bool
    {
        return $this->canRh($user)
            && ! $this->isDemandeInitiator($user, $demande)
            && $demande->statut === AvanceSalaireDemande::STATUT_EN_COURS_TRAITEMENT;
    }

    public function canRh(\App\Models\User $user): bool
    {
        return $user->isAdmin() || $user->isRh();
    }

    public function demandeEnFileRh(AvanceSalaireDemande $demande): bool
    {
        if ($demande->statut === AvanceSalaireDemande::STATUT_SOUMISE) {
            return true;
        }
        if ($demande->statut === AvanceSalaireDemande::STATUT_EN_ATTENTE
            && $demande->statut_avant_attente === AvanceSalaireDemande::STATUT_SOUMISE) {
            return true;
        }

        return false;
    }

    public function demandeEnFileFinance(AvanceSalaireDemande $demande): bool
    {
        if ($demande->statut === AvanceSalaireDemande::STATUT_EN_VALIDATION_FINANCE) {
            return true;
        }
        if ($demande->statut === AvanceSalaireDemande::STATUT_EN_ATTENTE
            && $demande->statut_avant_attente === AvanceSalaireDemande::STATUT_EN_VALIDATION_FINANCE) {
            return true;
        }

        return false;
    }

    public function authorizeView(\App\Models\User $user, AvanceSalaireDemande $demande): void
    {
        $user->profilCollaborateurAssocie();

        if ($user->isAdmin()) {
            return;
        }
        if ($user->profil && $demande->profile_id === $user->profil->id) {
            return;
        }
        if ($this->canRh($user) && $this->demandeEnFileRh($demande)) {
            return;
        }
        if ($this->canAccesValidationFinance($user) && $this->demandeEnFileFinance($demande)) {
            return;
        }
        if ($this->canRh($user) && in_array($demande->statut, [
            AvanceSalaireDemande::STATUT_EN_VALIDATION_FINANCE,
            AvanceSalaireDemande::STATUT_APPROUVEE,
            AvanceSalaireDemande::STATUT_EN_ATTENTE_PRISE_EN_CHARGE,
            AvanceSalaireDemande::STATUT_EN_COURS_TRAITEMENT,
            AvanceSalaireDemande::STATUT_TERMINEE,
            AvanceSalaireDemande::STATUT_REJETEE,
            AvanceSalaireDemande::STATUT_EN_ATTENTE,
        ], true)) {
            return;
        }
        if ($this->canAccesValidationFinance($user) && in_array($demande->statut, [
            AvanceSalaireDemande::STATUT_APPROUVEE,
            AvanceSalaireDemande::STATUT_EN_ATTENTE_PRISE_EN_CHARGE,
            AvanceSalaireDemande::STATUT_EN_COURS_TRAITEMENT,
            AvanceSalaireDemande::STATUT_TERMINEE,
            AvanceSalaireDemande::STATUT_REJETEE,
            AvanceSalaireDemande::STATUT_EN_ATTENTE,
        ], true)) {
            return;
        }

        abort(403);
    }
}
