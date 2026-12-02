<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('roles')
            ->where('slug', 'rh_remuneration')
            ->update([
                'nom' => 'Rémunération',
                'description' => 'Délégation RH — gestion de la rémunération uniquement (attribuable par le responsable RH)',
                'updated_at' => now(),
            ]);

        if (! DB::table('roles')->where('slug', 'rh_performance')->exists()) {
            DB::table('roles')->insert([
                'nom' => 'Performance',
                'slug' => 'rh_performance',
                'description' => 'Délégation RH — évaluations et import performance uniquement (attribuable par le responsable RH)',
                'actif' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        $roleId = DB::table('roles')->where('slug', 'rh_performance')->value('id');
        if ($roleId !== null) {
            DB::table('user_role')->where('role_id', $roleId)->delete();
            if (DB::getSchemaBuilder()->hasTable('profile_role')) {
                DB::table('profile_role')->where('role_id', $roleId)->delete();
            }
            DB::table('roles')->where('id', $roleId)->delete();
        }

        DB::table('roles')
            ->where('slug', 'rh_remuneration')
            ->update([
                'nom' => 'Rémunération & Performance',
                'description' => 'Délégation RH — gestion de la rémunération et des évaluations / import performance (attribuable par le responsable RH)',
                'updated_at' => now(),
            ]);
    }
};
