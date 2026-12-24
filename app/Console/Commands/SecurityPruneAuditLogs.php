<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SecurityPruneAuditLogs extends Command
{
    protected $signature = 'security:prune-audit-logs';

    protected $description = 'Purge les entrées d\'audit au-delà de la durée de conservation';

    public function handle(): int
    {
        $days = (int) config('security.audit_retention_days', 365);
        if ($days <= 0) {
            $this->info('Conservation illimitée : aucune purge.');

            return self::SUCCESS;
        }

        $deleted = DB::table('audit_logs')
            ->where('created_at', '<', now()->subDays($days))
            ->delete();

        $this->info("Entrées d'audit purgées : {$deleted}");

        return self::SUCCESS;
    }
}
