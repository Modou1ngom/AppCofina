<?php

namespace App\Support;

use App\Models\Profil;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class ProfilOrganisationSync
{
    public static function appliquer(Profil $profil): void
    {
        if (! Schema::hasColumn('profiles', 'departement_id')) {
            return;
        }

        $attributs = $profil->getAttributes();
        $departementId = self::idParNom('departements', $attributs['departement'] ?? null);
        $agenceId = self::idParNom('agences', $attributs['site'] ?? null);
        $serviceId = self::idParNom('services', $attributs['site'] ?? null);
        $directionId = self::idParNom('directions', $attributs['direction'] ?? null);

        if ($directionId === null && $departementId !== null) {
            $directionId = DB::table('departements')->where('id', $departementId)->value('direction_id');
            $directionId = $directionId !== null ? (int) $directionId : null;
        }

        $profil->departement_id = $departementId;
        $profil->agence_id = $agenceId;
        $profil->service_id = $serviceId;
        $profil->direction_id = $directionId;
    }

    public static function rattacherSelonNom(string $table, string $colonneProfil, string $colonneId, ?string $nom): void
    {
        if (! Schema::hasColumn('profiles', $colonneId)) {
            return;
        }

        $id = self::idParNom($table, $nom);
        if ($id === null || blank($nom)) {
            return;
        }

        $cle = mb_strtolower(trim((string) $nom));

        DB::table('profiles')
            ->whereRaw('lower(trim('.$colonneProfil.')) = ?', [$cle])
            ->update([$colonneId => $id]);
    }

    public static function idParNom(string $table, mixed $nom): ?int
    {
        $cle = mb_strtolower(trim((string) $nom));
        if ($cle === '' || ! Schema::hasTable($table)) {
            return null;
        }

        $ids = DB::table($table)
            ->whereRaw('lower(trim(nom)) = ?', [$cle])
            ->pluck('id');

        return $ids->count() === 1 ? (int) $ids->first() : null;
    }
}
