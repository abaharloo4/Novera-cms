<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Scheduled commands — run via `php artisan schedule:run` (Cron + Database Queue, no persistent worker)
Schedule::command('novera:publish-scheduled')->everyMinute()->withoutOverlapping();
Schedule::command('novera:outbox:dispatch')->everyFiveMinutes()->withoutOverlapping();
Schedule::command('novera:cache:cleanup')->daily()->withoutOverlapping();
Schedule::command('novera:license:refresh')->hourly()->withoutOverlapping();
Schedule::command('novera:backup')->daily()->withoutOverlapping();
