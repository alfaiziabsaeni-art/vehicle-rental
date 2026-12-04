<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\Payment;

/**
 * KAN-11 (auto-cancel) & KAN-17 (pengingat H-1 jam).
 * Dipanggil oleh scheduler tiap menit (routes/console.php),
 * dan juga di awal halaman booking/pembayaran tenant supaya tetap jalan
 * walaupun "php artisan schedule:work" belum dinyalakan saat development.
 */
class RentalAutomation
{
    // Batalkan booking yang belum dibayar sampai batas waktu habis
    public static function autoCancel(): int
    {
        $jumlah = 0;

        $expired = Payment::with('appointment.tenant', 'appointment.vehicle')
            ->whereIn('status', ['unpaid', 'pending'])
            ->where('expires_at', '<', now())
            ->whereHas('appointment', fn ($q) => $q->where('status', 'pending_payment'))
            ->get();

        foreach ($expired as $payment) {
            // pembayaran manual yang SUDAH dikonfirmasi tenant (pending) menunggu admin, jangan dibatalkan
            if ($payment->gateway === 'manual' && $payment->status === 'pending') {
                continue;
            }

            $payment->update(['status' => 'expired']);
            $payment->appointment->update(['status' => 'cancelled']);
            WhatsAppService::bookingCancelled($payment->appointment);
            $jumlah++;
        }

        // Booking yang tidak pernah dibuka halaman bayarnya (belum ada payment) lebih dari batas waktu
        $menit = (int) config('services.payment.expiry_minutes', 30);
        $tanpaBayar = Appointment::with('tenant', 'vehicle')
            ->where('status', 'pending_payment')
            ->whereDoesntHave('payments')
            ->where('created_at', '<', now()->subMinutes($menit))
            ->get();

        foreach ($tanpaBayar as $appointment) {
            $appointment->update(['status' => 'cancelled']);
            WhatsAppService::bookingCancelled($appointment);
            $jumlah++;
        }

        return $jumlah;
    }

    // Kirim pengingat WA 1 jam sebelum jadwal ambil (sekali saja per booking)
    public static function sendReminders(): int
    {
        $list = Appointment::with('tenant', 'vehicle')
            ->whereIn('status', ['confirmed', 'approved'])
            ->whereBetween('pickup_at', [now(), now()->addHour()])
            ->whereDoesntHave('whatsappNotifications', fn ($q) => $q->where('event_type', 'reminder_h1'))
            ->get();

        foreach ($list as $appointment) {
            WhatsAppService::reminder($appointment);
        }

        return $list->count();
    }
}