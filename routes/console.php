<?php

use App\Jobs\RemindStaleIssuesJob;
use App\Jobs\ScanDataQualityIssuesJob;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

// Data Quality scheduled jobs
Schedule::job(new ScanDataQualityIssuesJob)->dailyAt('07:00');
Schedule::job(new RemindStaleIssuesJob)->dailyAt('07:15');
