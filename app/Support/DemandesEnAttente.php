<?php

namespace App\Support;

use App\Models\AvanceSalaireDemande;
use App\Models\Habilitation;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Demandes en attente d'une validation de l'utilisateur connecté (cloche de l'en-tête).
 */
class DemandesEnAttente
{
    /**
     * @return list<array{libelle: string, compte: int, href: string}>
     */
    public static function pour(User $user): array
    {
        $user->profilCollaborateurAssocie();
        $profil = $user->profil;
        $elements = [];

        if ($profil) {
            $elements[] = [
                'libelle' => 'Habilitations à valider comme N+1',
                'compte' => Habilitation::query()
                    ->where('status', 'pending_n1')
                    ->whereHas('requester', fn ($q) => $q->where('n_plus_1_id', $profil->id))
                    ->count(),
                'href' => '/habilitations?filter=encours',
            ];
            $elements[] = [
                'libelle' => 'Habilitations à valider comme N+2',
                'compte' => Habilitation::query()
                    ->where('status', 'pending_n2')
                    ->whereHas('requester', fn ($q) => $q->where('n_plus_2_id', $profil->id))
                    ->count(),
                'href' => '/habilitations?filter=encours',
            ];
        }

        if ($user->isControle()) {
            $query = Habilitation::query()->where('status', 'pending_control');
            self::limiterAuxFiliales($query, $user);
            $elements[] = [
                'libelle' => 'Habilitations en attente de contrôle permanent',
                'compte' => $query->count(),
                'href' => '/habilitations?filter=encours',
            ];
        }

        if ($user->isAdmin() || $user->isRh()) {
            $elements[] = [
                'libelle' => 'Avances sur salaire à valider (RH)',
                'compte' => AvanceSalaireDemande::query()
                    ->where('user_id', '!=', $user->id)
                    ->where('statut', AvanceSalaireDemande::STATUT_SOUMISE)
                    ->count(),
                'href' => '/avances-salaire/validation-rh',
            ];
        }

        $estCfo = $user->isAdmin() || $user->isFinance();
        $estMd = $user->isAdmin() || $user->isMd();
        if ($estCfo || $estMd) {
            $elements[] = [
                'libelle' => 'Avances sur salaire à valider (CFO / MD)',
                'compte' => AvanceSalaireDemande::query()
                    ->where('user_id', '!=', $user->id)
                    ->where('statut', AvanceSalaireDemande::STATUT_EN_VALIDATION_FINANCE)
                    ->where(function (Builder $q) use ($estCfo, $estMd) {
                        if ($estCfo) {
                            $q->orWhereNull('cfo_validated_at');
                        }
                        if ($estMd) {
                            $q->orWhere(fn (Builder $q2) => $q2
                                ->where('rh_niveau_finance', 'md')
                                ->whereNotNull('cfo_validated_at'));
                        }
                    })
                    ->count(),
                'href' => '/avances-salaire/validation-finance',
            ];
        }

        return array_values(array_filter($elements, fn (array $e) => $e['compte'] > 0));
    }

    private static function limiterAuxFiliales(Builder $query, User $user): void
    {
        if ($user->isSuperAdmin()) {
            return;
        }

        $filialeIds = $user->isAdmin()
            ? $user->filiales()->get()->pluck('id')->all()
            : array_filter([session('current_filiale_id')]);

        if ($filialeIds === []) {
            if ($user->isAdmin()) {
                $query->whereRaw('0 = 1');
            }

            return;
        }

        $query->where(function (Builder $q) use ($filialeIds) {
            $q->whereHas('requester', fn ($s) => $s->whereIn('filiale_id', $filialeIds))
                ->orWhereHas('beneficiary', fn ($s) => $s->whereIn('filiale_id', $filialeIds));
        });
    }
}
