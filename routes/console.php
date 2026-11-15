<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Schedule::command('sip-tuntas:health')->everyMinute()->withoutOverlapping();
Schedule::command('sip-tuntas:sla-notifications')->dailyAt('08:00')->withoutOverlapping();
Schedule::command('sip-tuntas:retention --execute')->dailyAt('02:00')->withoutOverlapping()
    ->when(fn () => (bool) config('sip-tuntas.retention_execution_enabled'));

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');
