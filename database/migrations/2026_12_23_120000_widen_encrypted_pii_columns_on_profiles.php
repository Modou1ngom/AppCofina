<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Les valeurs chiffrées (AES) dépassent largement 64–255 caractères.
     *
     * @var list<string>
     */
    private array $columns = [
        'telephone',
        'telephone_professionnel',
        'numero_cni',
        'numero_compte',
        'email_personnel',
        'lieu_naissance',
        'numero_carte_assurance',
        'adresse',
    ];

    public function up(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            foreach ($this->columns as $column) {
                if (Schema::hasColumn('profiles', $column)) {
                    $table->text($column)->nullable()->change();
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('profiles', function (Blueprint $table) {
            if (Schema::hasColumn('profiles', 'telephone')) {
                $table->string('telephone', 64)->nullable()->change();
            }
            if (Schema::hasColumn('profiles', 'telephone_professionnel')) {
                $table->string('telephone_professionnel', 64)->nullable()->change();
            }
            if (Schema::hasColumn('profiles', 'numero_cni')) {
                $table->string('numero_cni', 64)->nullable()->change();
            }
            if (Schema::hasColumn('profiles', 'numero_compte')) {
                $table->string('numero_compte')->nullable()->change();
            }
            if (Schema::hasColumn('profiles', 'email_personnel')) {
                $table->string('email_personnel')->nullable()->change();
            }
            if (Schema::hasColumn('profiles', 'lieu_naissance')) {
                $table->string('lieu_naissance')->nullable()->change();
            }
            if (Schema::hasColumn('profiles', 'numero_carte_assurance')) {
                $table->string('numero_carte_assurance', 64)->nullable()->change();
            }
            if (Schema::hasColumn('profiles', 'adresse')) {
                $table->text('adresse')->nullable()->change();
            }
        });
    }
};
