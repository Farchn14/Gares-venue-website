<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Scheduler Otomatis Garés
Schedule::command('booking:sync-selesai')->everyTenMinutes();
Schedule::command('booking:send-reminders')->everyFifteenMinutes();

