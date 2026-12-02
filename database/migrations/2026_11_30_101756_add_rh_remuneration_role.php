<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $exists = DB::table('roles')->where('slug', 'rh_remuneration')->exists();
        if ($exists) {
            return;
        }

        DB::table('roles')->insert([
            'nom' => 'Rémunération & Performance',
            'slug' => 'rh_remuneration',
            'description' => 'Délégation RH — gestion de la rémunération et des évaluations / import performance (attribuable par le responsable RH)',
            'actif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function down(): void
    {
        $roleId = DB::table('roles')->where('slug', 'rh_remuneration')->value('id');
        if ($roleId === null) {
            return;
        }

        DB::table('user_role')->where('role_id', $roleId)->delete();
        if (DB::getSchemaBuilder()->hasTable('profile_role')) {
            DB::table('profile_role')->where('role_id', $roleId)->delete();
        }
        DB::table('roles')->where('id', $roleId)->delete();
    }
};
