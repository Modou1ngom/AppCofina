<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('profil_remunerations', function (Blueprint $table) {
            $table->string('departement', 255)->nullable()->after('date_integration');
        });
    }

    public function down(): void
    {
        Schema::table('profil_remunerations', function (Blueprint $table) {
            $table->dropColumn('departement');
        });
    }
};
