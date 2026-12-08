<?php

declare(strict_types=1);

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function (): void {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

$syncIntervalConfig = config('vtiger.catalog_sync_interval_minutes', 15);
$syncIntervalMinutes = is_numeric($syncIntervalConfig) ? max(1, min(59, (int) $syncIntervalConfig)) : 15;

$catalogSyncSchedule = Schedule::command('crm:sync-catalog')
    ->withoutOverlapping(10);

if ($syncIntervalMinutes === 15) {
    $catalogSyncSchedule->everyFifteenMinutes();
} else {
    $catalogSyncSchedule->cron("*/{$syncIntervalMinutes} * * * *");
}
