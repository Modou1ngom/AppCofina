<?php

use App\Support\ProfilOrganisationSync;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            if (! Schema::hasColumn('profiles', 'direction_id')) {
                $table->foreignId('direction_id')->nullable()->after('direction')->constrained('directions')->nullOnDelete();
            }
            if (! Schema::hasColumn('profiles', 'departement_id')) {
                $table->foreignId('departement_id')->nullable()->after('departement')->constrained('departements')->nullOnDelete();
            }
            if (! Schema::hasColumn('profiles', 'service_id')) {
                $table->foreignId('service_id')->nullable()->after('site')->constrained('services')->nullOnDelete();
            }
            if (! Schema::hasColumn('profiles', 'agence_id')) {
                $table->foreignId('agence_id')->nullable()->after('site')->constrained('agences')->nullOnDelete();
            }
        });

        if (! Schema::hasTable('profiles')) {
            return;
        }

        foreach (DB::table('profiles')->get(['id', 'departement', 'site', 'direction']) as $profil) {
            $departementId = ProfilOrganisationSync::idParNom('departements', $profil->departement);
            $agenceId = ProfilOrganisationSync::idParNom('agences', $profil->site);
            $serviceId = ProfilOrganisationSync::idParNom('services', $profil->site);
            $directionId = ProfilOrganisationSync::idParNom('directions', $profil->direction);

            if ($directionId === null && $departementId !== null) {
                $directionId = DB::table('departements')->where('id', $departementId)->value('direction_id');
                $directionId = $directionId !== null ? (int) $directionId : null;
            }

            DB::table('profiles')->where('id', $profil->id)->update([
                'direction_id' => $directionId,
                'departement_id' => $departementId,
                'service_id' => $serviceId,
                'agence_id' => $agenceId,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            foreach (['agence_id', 'service_id', 'departement_id', 'direction_id'] as $colonne) {
                if (Schema::hasColumn('profiles', $colonne)) {
                    $table->dropConstrainedForeignId($colonne);
                }
            }
        });
    }
};
