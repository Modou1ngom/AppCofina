<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('profiles') || ! Schema::hasColumn('profiles', 'poste_rec')) {
            return;
        }

        DB::table('profiles')
            ->where(function ($query) {
                $query->whereNull('fonction')->orWhere('fonction', '');
            })
            ->whereNotNull('poste_rec')
            ->where('poste_rec', '!=', '')
            ->update(['fonction' => DB::raw('poste_rec')]);
    }

    public function down(): void
    {
        //
    }
};
