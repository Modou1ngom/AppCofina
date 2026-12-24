<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('profil_documents', function (Blueprint $table) {
            $table->string('type', 40)->nullable()->after('libelle');
            $table->string('statut', 20)->default('valide')->after('chemin');
            $table->string('source', 20)->default('rh')->after('statut');
            $table->foreignId('soumis_par')->nullable()->after('source')->constrained('users')->nullOnDelete();
            $table->foreignId('valide_par')->nullable()->after('soumis_par')->constrained('users')->nullOnDelete();
            $table->timestamp('valide_le')->nullable()->after('valide_par');
            $table->text('motif_refus')->nullable()->after('valide_le');
        });
    }

    public function down(): void
    {
        Schema::table('profil_documents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('soumis_par');
            $table->dropConstrainedForeignId('valide_par');
            $table->dropColumn(['type', 'statut', 'source', 'valide_le', 'motif_refus']);
        });
    }
};
