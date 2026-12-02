<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('profil_evaluations', function (Blueprint $table) {
            $table->string('statut_evaluation', 100)->nullable()->after('annee');
            $table->string('note_finale', 50)->nullable()->after('statut_evaluation');
            $table->string('positionnement', 100)->nullable()->after('note_finale');
        });
    }

    public function down(): void
    {
        Schema::table('profil_evaluations', function (Blueprint $table) {
            $table->dropColumn(['statut_evaluation', 'note_finale', 'positionnement']);
        });
    }
};
