<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Pengingat WhatsApp H-2 & H-1: dicek setiap jam (menit ke-0).
// Di laptop jalankan: php artisan schedule:work
// Di Railway: Cron Service menjalankan `php artisan reminders:whatsapp` setiap jam.
Schedule::command('reminders:whatsapp')->hourly()->withoutOverlapping();
