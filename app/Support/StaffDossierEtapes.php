<?php

namespace App\Support;

use App\Models\User;

class StaffDossierEtapes
{
    public const VUE_ENSEMBLE = 'vue_ensemble';

    public const PARCOURS = 'parcours';

    public const REMUNERATION = 'remuneration';

    public const EVALUATION = 'evaluation';

    /**
     * Étapes du dossier staff visibles selon l'habilitation.
     * Rémunération et performance sont des délégations distinctes.
     *
     * @return list<array{key: string, label: string}>
     */
    public static function pour(?User $user): array
    {
        if ($user === null) {
            return [];
        }

        $etapes = [
            ['key' => self::VUE_ENSEMBLE, 'label' => "Vue d'ensemble"],
            ['key' => self::PARCOURS, 'label' => 'Parcours professionnel'],
        ];

        if (self::peutVoirRemuneration($user)) {
            $etapes[] = ['key' => self::REMUNERATION, 'label' => 'Rémunérations'];
        }

        if (self::peutVoirPerformance($user)) {
            $etapes[] = ['key' => self::EVALUATION, 'label' => 'Évaluations'];
        }

        return $etapes;
    }

    /**
     * La création n'inclut pas l'évaluation : elle se consulte ensuite sur la fiche.
     *
     * @return list<array{key: string, label: string}>
     */
    public static function pourCreation(?User $user): array
    {
        return array_values(array_filter(
            self::pour($user),
            fn (array $etape) => $etape['key'] !== self::EVALUATION,
        ));
    }

    public static function peutVoirRemuneration(?User $user): bool
    {
        return $user !== null && $user->peutGererRemuneration();
    }

    public static function peutVoirPerformance(?User $user): bool
    {
        return $user !== null && $user->peutGererPerformance();
    }

    /**
     * Au moins une des délégations sensibles (rémunération ou performance).
     */
    public static function peutVoirDonneesSensibles(?User $user): bool
    {
        return self::peutVoirRemuneration($user) || self::peutVoirPerformance($user);
    }

    /**
     * @return list<string>
     */
    public static function cles(?User $user): array
    {
        return array_column(self::pour($user), 'key');
    }

    public static function autorise(?User $user, string $cle): bool
    {
        return in_array($cle, self::cles($user), true);
    }
}
