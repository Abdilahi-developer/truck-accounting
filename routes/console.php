<?php

declare(strict_types=1);

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Scheduled jobs — the money pipeline runs itself
|--------------------------------------------------------------------------
|   hourly:    mark overdue invoices
|   daily:     alert on documents expiring in 60/30/7 days
|   weekly:    fetch EIA diesel price + build lane prices + weekly settlements
|   yearly:    1099 summary for owner operators
*/

Schedule::command('invoices:mark-overdue')->hourly();
Schedule::command('documents:alert-expiring')->dailyAt('08:00');
Schedule::command('diesel:fetch')->weeklyOn(1, '06:00'); // Mondays
Schedule::command('lanes:rebuild')->weeklyOn(1, '07:00');
Schedule::command('settlements:generate-weekly')->weeklyOn(0, '20:00'); // Sunday evening
Schedule::command('reports:generate-1099')->yearlyOn(1, 15, '09:00');
