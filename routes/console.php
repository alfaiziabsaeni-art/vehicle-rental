<?php

use Illuminate\Foundation\Inspiring;
use App\Services\RentalAutomation;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// KAN-11: batalkan otomatis booking yang lewat batas waktu bayar
Artisan::command('rental:auto-cancel', function () {
    $this->info('Booking dibatalkan: ' . RentalAutomation::autoCancel());
})->purpose('Batalkan booking yang tidak dibayar sampai batas waktu');

// KAN-17: pengingat WhatsApp 1 jam sebelum serah-terima
Artisan::command('rental:reminders', function () {
    $this->info('Pengingat terkirim: ' . RentalAutomation::sendReminders());
})->purpose('Kirim pengingat WhatsApp H-1 jam');

Schedule::command('rental:auto-cancel')->everyMinute();
Schedule::command('rental:reminders')->everyFiveMinutes();