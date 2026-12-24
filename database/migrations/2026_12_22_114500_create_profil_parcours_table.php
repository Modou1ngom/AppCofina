<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profil_parcours', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profil_id')->constrained('profiles')->cascadeOnDelete();
            $table->unsignedTinyInteger('rang');
            $table->string('poste');
            $table->string('departement')->nullable();
            $table->date('date_debut')->nullable();
            $table->date('date_fin')->nullable();
            $table->timestamps();

            $table->unique(['profil_id', 'rang']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profil_parcours');
    }
};
