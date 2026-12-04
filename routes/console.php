<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// NOTE: orders:auto-complete is intentionally disabled.
// Overdue active orders stay active ("LEWAT JATUH TEMPO") until manually completed.

// Clean up handover photos from completed orders older than 90 days (keeps order history intact)
Schedule::command('orders:cleanup-photos')->dailyAt('01:00');
