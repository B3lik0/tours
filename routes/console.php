<?php

use App\Services\Alerts\SchedulerHeartbeat;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// A dead cron cannot email about itself: this heartbeat is read by /health.
Schedule::call(fn () => SchedulerHeartbeat::touch())
    ->everyMinute()
    ->name('scheduler-heartbeat');

Schedule::command('orders:expire')->everyMinute()->withoutOverlapping();
Schedule::command('stripe:reconcile')->everyMinute()->withoutOverlapping();
Schedule::command('orders:send-emails')->everyMinute()->withoutOverlapping();
Schedule::command('analytics:prune')->daily();
Schedule::command('refunds:retry-pending')->everyFiveMinutes()->withoutOverlapping();
