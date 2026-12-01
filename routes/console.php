<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('app:notify-absent-teachers')->dailyAt('08:00');
Schedule::command('app:notify-missing-todo-list')->dailyAt('15:00');
Schedule::command('app:sync-missing-journal-alpa')->dailyAt('15:35');
Schedule::command('app:sync-missing-journal-alpa')->dailyAt('23:55');
Schedule::command('app:send-daily-reminders')->everyFifteenMinutes()->between('06:30', '17:00');
Schedule::command('fingerspot:sync')->everyTwoMinutes()->withoutOverlapping();
