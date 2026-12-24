<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('missions:send-reminders')->twiceDaily(8, 20);

Schedule::command('security:backup-daily')->dailyAt('02:15');
Schedule::command('security:prune-audit-logs')->dailyAt('03:00');
Schedule::command('security:encrypt-pii')->weeklyOn(0, '03:30');
