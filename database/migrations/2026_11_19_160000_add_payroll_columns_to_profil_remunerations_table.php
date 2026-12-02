<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('profil_remunerations', function (Blueprint $table) {
            $table->date('mois_concerne')->nullable();
            $table->date('date_integration')->nullable();
            $table->string('unite', 255)->nullable();
            $table->string('emploi_occupe', 255)->nullable();
            $table->string('qualification', 255)->nullable();
            $table->decimal('salaire_base', 15, 2)->nullable();
            $table->decimal('sursalaire', 15, 2)->nullable();
            $table->decimal('indemnite_anciennete', 15, 2)->nullable();
            $table->decimal('logement', 15, 2)->nullable();
            $table->decimal('affectation', 15, 2)->nullable();
            $table->decimal('interim', 15, 2)->nullable();
            $table->decimal('prime_exceptionnelle', 15, 2)->nullable();
            $table->decimal('commission', 15, 2)->nullable();
            $table->decimal('caisse', 15, 2)->nullable();
            $table->decimal('transport_imposable', 15, 2)->nullable();
            $table->decimal('treizieme_mois', 15, 2)->nullable();
            $table->decimal('gratification', 15, 2)->nullable();
            $table->decimal('conges', 15, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('profil_remunerations', function (Blueprint $table) {
            $table->dropColumn([
                'mois_concerne',
                'date_integration',
                'unite',
                'emploi_occupe',
                'qualification',
                'salaire_base',
                'sursalaire',
                'indemnite_anciennete',
                'logement',
                'affectation',
                'interim',
                'prime_exceptionnelle',
                'commission',
                'caisse',
                'transport_imposable',
                'treizieme_mois',
                'gratification',
                'conges',
            ]);
        });
    }
};
