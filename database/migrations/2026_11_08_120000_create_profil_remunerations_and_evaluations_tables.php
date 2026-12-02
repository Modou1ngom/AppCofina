<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('profil_remunerations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profil_id')->constrained('profiles')->cascadeOnDelete();
            $table->date('date_effet');
            $table->date('date_decision')->nullable();
            $table->decimal('ancien_brut', 15, 2)->nullable();
            $table->decimal('nouveau_brut', 15, 2);
            $table->decimal('ancien_net', 15, 2)->nullable();
            $table->decimal('nouveau_net', 15, 2);
            $table->string('motif', 50)->default('embauche');
            $table->text('commentaire')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('profil_evaluations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('profil_id')->constrained('profiles')->cascadeOnDelete();
            $table->unsignedSmallInteger('annee')->nullable();
            $table->string('position_9box_precedente', 100)->nullable();
            $table->string('position_9box_actuelle', 100)->nullable();
            $table->text('parcours_annee')->nullable();
            $table->string('mdv_precedent', 255)->nullable();
            $table->string('mdv_actuel', 255)->nullable();
            $table->string('risque_depart', 20)->nullable();
            $table->string('prochain_poste', 255)->nullable();
            $table->string('readiness', 100)->nullable();
            $table->text('commentaire')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profil_evaluations');
        Schema::dropIfExists('profil_remunerations');
    }
};
