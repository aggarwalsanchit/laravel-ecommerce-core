<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

\Illuminate\Support\Facades\Schedule::command('payments:maintain-razorpay --expire')->hourly()->withoutOverlapping(120);

\Illuminate\Support\Facades\Schedule::command('payments:reconcile-subscriptions')->hourly()->withoutOverlapping(120);

\Illuminate\Support\Facades\Schedule::command("payments:sync-recurring")->hourly()->withoutOverlapping(120);

\Illuminate\Support\Facades\Schedule::command("payments:sync-subscription-refunds")->hourly()->withoutOverlapping(120);

\Illuminate\Support\Facades\Schedule::command('notifications:subscription-expiry')->daily()->withoutOverlapping(120);

\Illuminate\Support\Facades\Schedule::command("notifications:prune-read")->daily()->withoutOverlapping(120);

\Illuminate\Support\Facades\Schedule::command('notifications:deliver-emails')->everyMinute()->withoutOverlapping(10);

\Illuminate\Support\Facades\Schedule::command('payments:reconcile-route-test')->everyFifteenMinutes()->withoutOverlapping(20);

\Illuminate\Support\Facades\Schedule::command('payments:reconcile-prepaid')->everyFiveMinutes()->withoutOverlapping(120);

\Illuminate\Support\Facades\Schedule::command('analytics:aggregate --limit=2000')->everyFiveMinutes()->withoutOverlapping(10);
