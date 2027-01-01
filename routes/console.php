<?php

use App\Services\Printlet\PrintletConfig;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Printlet reconciliation runs only once an API key is configured (cron must call `schedule:run`).
// Hourly, and in the same minute, so the app can sleep between runs; webhooks deliver updates promptly.
$printletConfigured = fn () => app(PrintletConfig::class)->isConfigured();

Schedule::command('printlet:sync-events')->hourly()->withoutOverlapping()->when($printletConfigured);
Schedule::command('printlet:sync-catalog --changes')->hourly()->withoutOverlapping()->when($printletConfigured);
Schedule::command('printlet:sync-catalog')->dailyAt('03:00')->withoutOverlapping()->when($printletConfigured);

// Artists hear about their first sale at once; later sales arrive in one evening summary (Cairo time).
Schedule::command('artists:send-sale-summaries')->dailyAt('20:00')->timezone('Africa/Cairo')->withoutOverlapping();
