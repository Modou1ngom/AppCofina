<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('profil_mouvements')
            ->where('type', 'changement_poste')
            ->whereRaw("COALESCE(fonction_avant, '') = COALESCE(fonction_apres, '')")
            ->whereRaw("COALESCE(departement_avant, '') = COALESCE(departement_apres, '')")
            ->whereRaw("COALESCE(site_avant, '') = COALESCE(site_apres, '')")
            ->delete();
    }

    public function down(): void
    {
        // Les faux changements de poste ne sont pas restaurés.
    }
};
