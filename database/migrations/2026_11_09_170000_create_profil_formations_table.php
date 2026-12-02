<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profil_formations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profil_id')->constrained('profiles')->cascadeOnDelete();
            $table->string('type', 20);
            $table->string('intitule');
            $table->string('organisme')->nullable();
            $table->unsignedSmallInteger('annee')->nullable();
            $table->string('piece_nom')->nullable();
            $table->string('piece_chemin')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profil_formations');
    }
};
