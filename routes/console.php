<?php

/*
 * routes/console.php - closure commands AND the scheduler (level 85).
 * In Laravel 12 this file replaces the old app/Console/Kernel.php schedule().
 *
 * How scheduling works: Laravel itself does not wake up on a timer. ONE
 * outside trigger must ask every minute: "anything due?"
 *   - Local learning:  php artisan schedule:work   (leave it running; it
 *     checks every minute and runs whatever is due)
 *   - Linux server:    one cron line: * * * * * cd /path && php artisan schedule:run
 *   - Windows:         Task Scheduler -> a task every minute running
 *     php artisan schedule:run in the project folder (or just schedule:work
 *     in a terminal while you learn).
 * See what is scheduled: php artisan schedule:list
 */

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Level 85: run the deals report every morning. withoutOverlapping() = if
// yesterday's run somehow still runs, skip instead of stacking a second one.
// To WATCH it fire while learning, temporarily change ->dailyAt('08:00')
// to ->everyMinute(), run `php artisan schedule:work`, and refresh level 85.
Schedule::command('lab:deals-report')->dailyAt('08:00')->withoutOverlapping();
