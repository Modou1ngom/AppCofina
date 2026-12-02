<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            $table->string('poste_rec', 255)->nullable()->after('categorie');
            $table->string('niveau_rec', 100)->nullable()->after('poste_rec');
            $table->string('domaine_rec', 255)->nullable()->after('niveau_rec');
        });
    }

    public function down(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            $table->dropColumn(['poste_rec', 'niveau_rec', 'domaine_rec']);
        });
    }
};
