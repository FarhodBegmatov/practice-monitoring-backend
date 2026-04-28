<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command('app:send-report-reminders')->dailyAt('15:00');

// Har kuni (Yakshanbadan tashqari) 09:00 va 16:00 da davomat reminderlari
Schedule::command('app:send-attendance-reminders')->dailyAt('09:00')->skip(fn() => now()->isSunday());
Schedule::command('app:send-attendance-reminders')->dailyAt('16:00')->skip(fn() => now()->isSunday());
