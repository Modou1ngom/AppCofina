<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            $table->string('cv_nom')->nullable();
            $table->string('cv_chemin')->nullable();
            $table->foreignId('cv_document_id')->nullable()->constrained('profil_documents')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            $table->dropConstrainedForeignId('cv_document_id');
            $table->dropColumn(['cv_nom', 'cv_chemin']);
        });
    }
};
