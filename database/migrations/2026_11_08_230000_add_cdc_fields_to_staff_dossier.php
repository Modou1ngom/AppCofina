<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            $table->string('lieu_naissance')->nullable();
            $table->string('email_personnel')->nullable();
            $table->string('telephone_professionnel', 64)->nullable();
            $table->text('adresse')->nullable();
            $table->json('ayants_droit')->nullable();
            $table->boolean('adhesion_assurance')->nullable();
            $table->string('assureur')->nullable();
            $table->string('taux_couverture', 20)->nullable();
            $table->json('beneficiaires_assurance')->nullable();
            $table->string('direction')->nullable();
            $table->string('code_poste', 64)->nullable();
            $table->string('famille_metier')->nullable();
            $table->string('niveau', 100)->nullable();
            $table->string('equipe')->nullable();
            $table->foreignId('responsable_fonctionnel_id')->nullable()->constrained('profiles')->nullOnDelete();
            $table->string('niveau_hierarchique', 100)->nullable();
            $table->unsignedSmallInteger('nombre_supervises')->nullable();
            $table->string('statut_professionnel', 20)->nullable();
            $table->date('date_debut_essai')->nullable();
            $table->date('date_fin_essai')->nullable();
            $table->string('validation_essai', 20)->nullable();
            $table->string('pays', 100)->nullable();
            $table->string('ville', 100)->nullable();
            $table->string('mode_travail', 30)->nullable();
            $table->date('date_derniere_affectation')->nullable();
            $table->string('piece_identite_nom')->nullable();
            $table->string('piece_identite_chemin')->nullable();
            $table->string('document_contrat_nom')->nullable();
            $table->string('document_contrat_chemin')->nullable();
        });

        Schema::table('profil_evaluations', function (Blueprint $table) {
            $table->text('forces')->nullable();
            $table->text('gaps')->nullable();
            $table->string('adn_cofina')->nullable();
            $table->text('competences_techniques')->nullable();
            $table->string('engagement')->nullable();
        });

        Schema::table('profil_remunerations', function (Blueprint $table) {
            $table->string('piece_nom')->nullable();
            $table->string('piece_chemin')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('profil_remunerations', function (Blueprint $table) {
            $table->dropColumn(['piece_nom', 'piece_chemin']);
        });

        Schema::table('profil_evaluations', function (Blueprint $table) {
            $table->dropColumn(['forces', 'gaps', 'adn_cofina', 'competences_techniques', 'engagement']);
        });

        Schema::table('profiles', function (Blueprint $table) {
            $table->dropConstrainedForeignId('responsable_fonctionnel_id');
            $table->dropColumn([
                'lieu_naissance',
                'email_personnel',
                'telephone_professionnel',
                'adresse',
                'ayants_droit',
                'adhesion_assurance',
                'assureur',
                'taux_couverture',
                'beneficiaires_assurance',
                'direction',
                'code_poste',
                'famille_metier',
                'niveau',
                'equipe',
                'niveau_hierarchique',
                'nombre_supervises',
                'statut_professionnel',
                'date_debut_essai',
                'date_fin_essai',
                'validation_essai',
                'pays',
                'ville',
                'mode_travail',
                'date_derniere_affectation',
                'piece_identite_nom',
                'piece_identite_chemin',
                'document_contrat_nom',
                'document_contrat_chemin',
            ]);
        });
    }
};
