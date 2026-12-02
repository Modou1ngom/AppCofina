<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('departements', function (Blueprint $table) {
            $table->string('direction')->nullable()->after('nom');
        });

        Schema::table('agences', function (Blueprint $table) {
            $table->foreignId('departement_id')
                ->nullable()
                ->after('filiale_id')
                ->constrained('departements')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('agences', function (Blueprint $table) {
            $table->dropConstrainedForeignId('departement_id');
        });

        Schema::table('departements', function (Blueprint $table) {
            $table->dropColumn('direction');
        });
    }
};
