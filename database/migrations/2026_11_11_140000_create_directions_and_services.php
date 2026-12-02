<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('directions', function (Blueprint $table) {
            $table->id();
            $table->string('nom')->unique();
            $table->text('description')->nullable();
            $table->boolean('actif')->default(true);
            $table->timestamps();
        });

        Schema::table('departements', function (Blueprint $table) {
            $table->foreignId('direction_id')
                ->nullable()
                ->constrained('directions')
                ->nullOnDelete();
        });

        Schema::create('services', function (Blueprint $table) {
            $table->id();
            $table->foreignId('departement_id')->constrained('departements')->cascadeOnDelete();
            $table->string('nom');
            $table->text('description')->nullable();
            $table->boolean('actif')->default(true);
            $table->timestamps();
            $table->unique(['departement_id', 'nom']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('services');

        Schema::table('departements', function (Blueprint $table) {
            $table->dropConstrainedForeignId('direction_id');
        });

        Schema::dropIfExists('directions');
    }
};
