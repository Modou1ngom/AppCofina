<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $this->ajouterIndex('profiles', 'statut', 'profiles_statut_index');
        $this->ajouterIndex('profiles', 'departement', 'profiles_departement_index');
        $this->ajouterIndex('profiles', 'site', 'profiles_site_index');
        $this->ajouterIndex('profiles', 'direction', 'profiles_direction_index');
        $this->ajouterIndex('profiles', 'matricule_sirh', 'profiles_matricule_sirh_index');
        $this->ajouterIndex('habilitations', 'status', 'habilitations_status_index');
        $this->ajouterIndex('missions', 'status', 'missions_status_index');
        $this->ajouterIndex('missions', 'current_step', 'missions_current_step_index');
    }

    public function down(): void
    {
        $this->retirerIndex('profiles', 'profiles_statut_index');
        $this->retirerIndex('profiles', 'profiles_departement_index');
        $this->retirerIndex('profiles', 'profiles_site_index');
        $this->retirerIndex('profiles', 'profiles_direction_index');
        $this->retirerIndex('profiles', 'profiles_matricule_sirh_index');
        $this->retirerIndex('habilitations', 'habilitations_status_index');
        $this->retirerIndex('missions', 'missions_status_index');
        $this->retirerIndex('missions', 'missions_current_step_index');
    }

    private function ajouterIndex(string $table, string $colonne, string $nom): void
    {
        if (! Schema::hasTable($table) || ! Schema::hasColumn($table, $colonne) || Schema::hasIndex($table, $nom)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($colonne, $nom) {
            $blueprint->index($colonne, $nom);
        });
    }

    private function retirerIndex(string $table, string $nom): void
    {
        if (! Schema::hasTable($table) || ! Schema::hasIndex($table, $nom)) {
            return;
        }

        Schema::table($table, function (Blueprint $blueprint) use ($nom) {
            $blueprint->dropIndex($nom);
        });
    }
};
