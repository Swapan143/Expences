<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('expenses:send-summary daily')
    ->dailyAt('08:00')
    ->withoutOverlapping();

Schedule::command('expenses:send-summary weekly')
    ->weeklyOn(1, '08:00')
    ->withoutOverlapping();

Schedule::command('meetings:send-reminders')
    ->everyMinute()
    ->withoutOverlapping();
