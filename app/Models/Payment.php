<?php

namespace App\Models;

use App\Services\WhatsAppService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class Payment extends Model
{
    protected $fillable = [
        'appointment_id', 'gateway', 'gateway_order_id', 'amount',
        'status', 'snap_token', 'payment_url', 'expires_at', 'paid_at',
    ];

    protected $casts = [
        'expires_at' => 'datetime',
        'paid_at'    => 'datetime',
    ];

    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }

    public const STATUS_LABEL = [
        'unpaid'   => 'Belum Dibayar',
        'pending'  => 'Menunggu Konfirmasi',
        'paid'     => 'Lunas',
        'expired'  => 'Kedaluwarsa',
        'rejected' => 'Ditolak',
        'failed'   => 'Gagal',
    ];

    public function statusLabel(): string
    {
        // pembayaran midtrans "pending" artinya tenant belum menyelesaikan bayar di Midtrans
        if ($this->status === 'pending' && $this->gateway === 'midtrans') {
            return 'Belum Dibayar';
        }

        return self::STATUS_LABEL[$this->status] ?? ucfirst($this->status);
    }

    // Masih boleh dibayar: belum lunas & waktunya belum habis
    public function isPayable(): bool
    {
        $belumBayar = $this->status === 'unpaid' || ($this->status === 'pending' && $this->gateway === 'midtrans');

        return $belumBayar && $this->expires_at && $this->expires_at->isFuture();
    }

    /**
     * Tandai lunas: booking jadi confirmed, QR Pass terbit, kirim WA.
     * Dipakai oleh admin approve (manual) dan notifikasi Midtrans.
     */
    public function markPaid(): void
    {
        if ($this->status === 'paid') {
            return;
        }

        DB::transaction(function () {
            $this->update(['status' => 'paid', 'paid_at' => now()]);
            $this->appointment->update([
                'status'       => 'confirmed',
                'qr_token'     => $this->appointment->qr_token ?: (string) Str::uuid(),
                'qr_issued_at' => now(),
            ]);
        });

        WhatsAppService::paymentApproved($this->appointment->fresh(['tenant', 'vehicle']));
    }
}