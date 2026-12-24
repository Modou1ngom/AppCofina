<?php

use App\Models\Agence;
use App\Models\Profil;
use App\Support\StructureTableau;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (! DB::getSchemaBuilder()->hasTable('agences')) {
            return;
        }

        $agences = Agence::query()->orderBy('id')->get();
        $groupes = $agences->groupBy(fn (Agence $agence) => StructureTableau::cleLieu($agence->nom));

        foreach ($groupes as $cle => $groupe) {
            if ($cle === '' || $groupe->count() < 2) {
                continue;
            }

            $canon = $groupe->sortBy(fn (Agence $agence) => sprintf(
                '%d%d%d%d%05d',
                $agence->chef_agence_id ? 0 : 1,
                filled($agence->code_agent) ? 0 : 1,
                $agence->departement_id ? 0 : 1,
                mb_strtoupper($agence->nom) === $agence->nom ? 1 : 0,
                $agence->id,
            ))->first();

            if ($canon === null) {
                continue;
            }

            foreach ($groupe as $doublon) {
                if ($doublon->id === $canon->id) {
                    continue;
                }

                if (DB::getSchemaBuilder()->hasTable('agence_user')) {
                    $deja = DB::table('agence_user')->where('agence_id', $canon->id)->pluck('user_id');
                    DB::table('agence_user')
                        ->where('agence_id', $doublon->id)
                        ->whereIn('user_id', $deja)
                        ->delete();
                    DB::table('agence_user')
                        ->where('agence_id', $doublon->id)
                        ->update(['agence_id' => $canon->id]);
                }

                $doublon->delete();
            }
        }

        $noms = Agence::query()->orderBy('id')->get()->keyBy(fn (Agence $agence) => StructureTableau::cleLieu($agence->nom));

        Profil::query()
            ->whereNotNull('site')
            ->where('site', '!=', '')
            ->orderBy('id')
            ->each(function (Profil $profil) use ($noms) {
                $canon = $noms->get(StructureTableau::cleLieu($profil->site));
                if ($canon !== null && $profil->site !== $canon->nom) {
                    $profil->site = $canon->nom;
                    $profil->save();
                }
            });
    }

    public function down(): void
    {
        //
    }
};
