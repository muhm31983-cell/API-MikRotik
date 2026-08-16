<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// NOC Monitoring Job & Attendance Sync
Schedule::command('noc:monitor')->everyMinute();
Schedule::command('sync:attendance')->everyMinute();
