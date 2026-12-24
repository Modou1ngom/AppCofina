<?php

use App\Support\HierarchieN1Sync;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        HierarchieN1Sync::recalculerNPlus2();
        HierarchieN1Sync::synchroniserTous();
    }

    public function down(): void
    {
        // Les N+2 recalculés et les manager_id alignés restent la hiérarchie RH de référence.
    }
};
