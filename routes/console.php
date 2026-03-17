<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Comando esistente
Schedule::command('tasks:send-reminders')->dailyAt('08:00');

// 🔔 Nuovi comandi per notifiche push
Schedule::command('notifications:send-scheduled')
    ->dailyAt('08:00')
    ->timezone('Europe/Rome');

Schedule::command('notifications:send-scheduled')
    ->dailyAt('14:00')
    ->timezone('Europe/Rome');
