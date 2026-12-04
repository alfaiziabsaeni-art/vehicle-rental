<?php

namespace App\Services;

use App\Models\Appointment;
use App\Models\WhatsappNotification;
use App\Support\Phone;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * KAN-17: Notifikasi WhatsApp untuk Tenant.
 *
 * Kalau FONNTE_TOKEN diisi di .env, pesan benar-benar dikirim lewat API Fonnte.
 * Kalau kosong (mode development), pesan cuma dicatat di tabel whatsapp_notifications
 * dengan status "logged", jadi tetap bisa dicek tanpa kirim WA sungguhan.
 */
class WhatsAppService
{
    public static function send(Appointment $appointment, string $eventType, string $message): WhatsappNotification
    {
        $phone = Phone::normalize($appointment->tenant->phone ?? null);

        $notif = WhatsappNotification::create([
            'appointment_id'  => $appointment->id,
            'recipient_phone' => $phone ?? '-',
            'event_type'      => $eventType,
            'message_body'    => $message,
            'status'          => 'queued',
        ]);

        if (! $phone) {
            $notif->update(['status' => 'no_phone']);
            return $notif;
        }

        $token = config('services.fonnte.token');
        if (! $token) {
            $notif->update(['status' => 'logged', 'sent_at' => now()]);
            return $notif;
        }

        try {
            $response = Http::timeout(10)
                ->withHeaders(['Authorization' => $token])
                ->asForm()
                ->post('https://api.fonnte.com/send', [
                    'target'  => $phone,
                    'message' => $message,
                ]);

            $berhasil = $response->successful() && $response->json('status') == true;
            $notif->update([
                'status'  => $berhasil ? 'sent' : 'failed',
                'sent_at' => $berhasil ? now() : null,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Gagal kirim WhatsApp: ' . $e->getMessage());
            $notif->update(['status' => 'failed']);
        }

        return $notif;
    }

    // ===== Template pesan =====

    public static function bookingCreated(Appointment $a, $expiresAt): void
    {
        self::send($a, 'payment_pending',
            "Halo {$a->tenant->name}, booking {$a->booking_code} ({$a->vehicle->name}) berhasil dibuat.\n"
            . "Jadwal ambil: " . $a->pickup_at->format('d/m/Y H:i') . "\n"
            . "Total: Rp " . number_format($a->total_price, 0, ',', '.') . "\n"
            . "Selesaikan pembayaran sebelum " . $expiresAt->format('d/m/Y H:i') . ", lewat dari itu booking otomatis dibatalkan.\n"
            . route('payments.create', ['appointment_id' => $a->id]));
    }

    public static function paymentApproved(Appointment $a): void
    {
        self::send($a, 'payment_approved',
            "Pembayaran booking {$a->booking_code} LUNAS. QR Pass kamu sudah terbit.\n"
            . "Tunjukkan QR Pass ke petugas saat serah-terima " . $a->pickup_at->format('d/m/Y H:i') . ".\n"
            . "Kode pass: {$a->qr_token}\n"
            . route('passes.show', $a->id));
    }

    public static function bookingCancelled(Appointment $a): void
    {
        self::send($a, 'auto_cancelled',
            "Booking {$a->booking_code} ({$a->vehicle->name}) dibatalkan otomatis karena batas waktu pembayaran habis. "
            . "Silakan booking ulang kalau masih butuh kendaraan.");
    }

    public static function reminder(Appointment $a): void
    {
        self::send($a, 'reminder_h1',
            "Pengingat: serah-terima {$a->vehicle->name} ({$a->booking_code}) jam " . $a->pickup_at->format('H:i') . " hari ini. "
            . "Jangan lupa bawa KTP/SIM dan tunjukkan QR Pass.\n" . route('passes.show', $a->id));
    }
}