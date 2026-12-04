<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Auto-complete expired orders daily at midnight
Schedule::command('orders:auto-complete')->daily();

// Clean up handover photos from completed orders older than 90 days (keeps order history intact)
Schedule::command('orders:cleanup-photos')->dailyAt('01:00');
