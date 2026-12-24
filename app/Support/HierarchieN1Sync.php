<?php

namespace App\Support;

use App\Models\Profil;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class HierarchieN1Sync
{
    public static function synchroniserDepuisProfil(Profil $profil): void
    {
        if (! Schema::hasColumn('users', 'manager_id')) {
            return;
        }

        $user = self::utilisateurPourProfil($profil);
        if ($user === null) {
            return;
        }

        $managerId = null;
        if ($profil->n_plus_1_id) {
            $nPlus1 = Profil::query()->find($profil->n_plus_1_id);
            $managerId = $nPlus1 ? self::utilisateurPourProfil($nPlus1)?->id : null;
        }

        if ((int) ($user->manager_id ?? 0) === (int) ($managerId ?? 0)) {
            return;
        }

        $user->forceFill(['manager_id' => $managerId])->saveQuietly();
    }

    public static function synchroniserTous(): void
    {
        if (! Schema::hasColumn('users', 'manager_id') || ! Schema::hasTable('profiles')) {
            return;
        }

        $usersParEmail = [];
        foreach (DB::table('users')->get(['id', 'email', 'manager_id']) as $user) {
            $email = mb_strtolower(trim((string) $user->email));
            if ($email !== '') {
                $usersParEmail[$email] = $user;
            }
        }

        $profils = DB::table('profiles')->get(['id', 'email', 'n_plus_1_id']);
        $profilsParId = $profils->keyBy('id');

        foreach ($profils as $profil) {
            $email = mb_strtolower(trim((string) $profil->email));
            if ($email === '' || ! isset($usersParEmail[$email])) {
                continue;
            }

            $managerId = null;
            if ($profil->n_plus_1_id && $profilsParId->has($profil->n_plus_1_id)) {
                $nPlus1Email = mb_strtolower(trim((string) $profilsParId[$profil->n_plus_1_id]->email));
                $managerId = $nPlus1Email !== '' && isset($usersParEmail[$nPlus1Email])
                    ? (int) $usersParEmail[$nPlus1Email]->id
                    : null;
            }

            $user = $usersParEmail[$email];
            if ((int) ($user->manager_id ?? 0) === (int) ($managerId ?? 0)) {
                continue;
            }

            DB::table('users')->where('id', $user->id)->update(['manager_id' => $managerId]);
            $user->manager_id = $managerId;
        }
    }

    public static function recalculerNPlus2(): void
    {
        if (! Schema::hasColumn('profiles', 'n_plus_2_id')) {
            return;
        }

        $nPlus1ParId = DB::table('profiles')->pluck('n_plus_1_id', 'id');

        foreach (DB::table('profiles')->get(['id', 'n_plus_1_id', 'n_plus_2_id']) as $profil) {
            $attendu = null;
            $nPlus1Id = $profil->n_plus_1_id !== null ? (int) $profil->n_plus_1_id : null;
            if ($nPlus1Id !== null && $nPlus1Id !== (int) $profil->id) {
                $nPlus2Id = $nPlus1ParId[$nPlus1Id] ?? $nPlus1ParId[(string) $nPlus1Id] ?? null;
                if ($nPlus2Id !== null && (int) $nPlus2Id !== $nPlus1Id) {
                    $attendu = (int) $nPlus2Id;
                }
            }

            $actuel = $profil->n_plus_2_id !== null ? (int) $profil->n_plus_2_id : null;
            if ($actuel === $attendu) {
                continue;
            }

            DB::table('profiles')->where('id', $profil->id)->update(['n_plus_2_id' => $attendu]);
        }
    }

    private static function utilisateurPourProfil(Profil $profil): ?User
    {
        $email = mb_strtolower(trim((string) $profil->email));
        if ($email === '') {
            return null;
        }

        return User::query()
            ->whereRaw('LOWER(TRIM(email)) = ?', [$email])
            ->first();
    }
}
