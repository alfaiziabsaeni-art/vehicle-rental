<?php

namespace App\Services;

use App\Models\Payment;
use Illuminate\Support\Facades\Http;

/**
 * KAN-12: Integrasi pembayaran Midtrans Snap (sandbox).
 * Dokumentasi: https://docs.midtrans.com/reference/snap-api
 */
class MidtransService
{
    public static function enabled(): bool
    {
        return (bool) config('services.midtrans.server_key');
    }

    public static function snapJsUrl(): string
    {
        return config('services.midtrans.is_production')
            ? 'https://app.midtrans.com/snap/snap.js'
            : 'https://app.sandbox.midtrans.com/snap/snap.js';
    }

    private static function snapApi(): string
    {
        return config('services.midtrans.is_production')
            ? 'https://app.midtrans.com/snap/v1/transactions'
            : 'https://app.sandbox.midtrans.com/snap/v1/transactions';
    }

    private static function coreApi(): string
    {
        return config('services.midtrans.is_production')
            ? 'https://api.midtrans.com/v2'
            : 'https://api.sandbox.midtrans.com/v2';
    }

    // Buat transaksi Snap -> dapat snap_token & redirect_url
    public static function createTransaction(Payment $payment): array
    {
        $appointment = $payment->appointment;
        $sisaMenit = max(1, (int) ceil(now()->diffInMinutes($payment->expires_at)));

        $response = Http::timeout(15)
            ->withBasicAuth(config('services.midtrans.server_key'), '')
            ->acceptJson()
            ->post(self::snapApi(), [
                'transaction_details' => [
                    'order_id'     => $payment->gateway_order_id,
                    'gross_amount' => (int) $payment->amount,
                ],
                'item_details' => [[
                    'id'       => 'VEH-' . $appointment->vehicle_id,
                    'price'    => (int) $payment->amount,
                    'quantity' => 1,
                    'name'     => substr('Sewa ' . $appointment->vehicle->name, 0, 50),
                ]],
                'customer_details' => [
                    'first_name' => $appointment->tenant->name,
                    'email'      => $appointment->tenant->email,
                    'phone'      => $appointment->tenant->phone,
                ],
                // samakan masa berlaku dengan countdown di website
                'expiry' => [
                    'unit'     => 'minute',
                    'duration' => $sisaMenit,
                ],
                'callbacks' => [
                    'finish' => route('payments.show', $payment->id),
                ],
            ]);

        $response->throw();

        return [
            'token'        => $response->json('token'),
            'redirect_url' => $response->json('redirect_url'),
        ];
    }

    // Ambil status transaksi langsung dari Midtrans (dipakai tombol "Cek status")
    public static function getStatus(string $orderId): array
    {
        $response = Http::timeout(15)
            ->withBasicAuth(config('services.midtrans.server_key'), '')
            ->acceptJson()
            ->get(self::coreApi() . '/' . $orderId . '/status');

        return $response->json() ?? [];
    }

    // Cek tanda tangan notifikasi: sha512(order_id + status_code + gross_amount + server_key)
    public static function validSignature(array $data): bool
    {
        $hitung = hash('sha512',
            ($data['order_id'] ?? '') . ($data['status_code'] ?? '') . ($data['gross_amount'] ?? '') . config('services.midtrans.server_key'));

        return hash_equals($hitung, $data['signature_key'] ?? '');
    }

    // Terapkan status dari Midtrans ke payment kita
    public static function applyStatus(Payment $payment, array $data): void
    {
        $status = $data['transaction_status'] ?? null;
        $fraud  = $data['fraud_status'] ?? 'accept';

        if ($status === 'settlement' || ($status === 'capture' && $fraud === 'accept')) {
            $payment->markPaid();
        } elseif (in_array($status, ['expire', 'cancel', 'deny', 'failure'])) {
            if ($payment->status !== 'paid') {
                $payment->update(['status' => $status === 'expire' ? 'expired' : 'failed']);
                if ($payment->appointment->status === 'pending_payment') {
                    $payment->appointment->update(['status' => 'cancelled']);
                }
            }
        }
    }
}