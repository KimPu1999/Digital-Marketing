<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('crm:mark-overdue-follow-ups')->hourly();
Schedule::command('performance:evaluate-alerts')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('performance:purge-telemetry')->daily()->withoutOverlapping();
