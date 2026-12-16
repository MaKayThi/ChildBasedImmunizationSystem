<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Services\MyImmunizationMonitoringService;

// Example built-in command
Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

Artisan::command('vaccination-schedules:refresh-statuses', function (
    MyImmunizationMonitoringService $service
): void {
    $updated = $service->refreshScheduleStatuses();
    $this->info("Updated {$updated} vaccination schedule statuses.");
})->purpose('Refresh upcoming, overdue, completed, and skipped vaccination schedule statuses');

Schedule::command('vaccination-schedules:refresh-statuses')
    ->dailyAt('00:05')
    ->withoutOverlapping();