<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class Appointment extends Model
{
    protected $fillable = [
        'booking_code', 'tenant_id', 'vehicle_id', 'pickup_at', 'return_at',
        'total_price', 'status', 'qr_token', 'qr_issued_at',
    ];

    protected $casts = [
        'pickup_at'    => 'datetime',
        'return_at'    => 'datetime',
        'qr_issued_at' => 'datetime',
    ];

    public function tenant()
    {
        return $this->belongsTo(User::class, 'tenant_id');
    }

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    // Jam serah-terima yang bisa dipilih di Smart Slot Picker (KAN-9)
    public const SLOT_JAM = [
        '08:00', '09:00', '10:00', '11:00', '12:00', '13:00', '14:00',
        '15:00', '16:00', '17:00', '18:00', '19:00', '20:00',
    ];

    // Label status untuk ditampilkan ke tenant
    public const STATUS_LABEL = [
        'pending_payment' => 'Menunggu Pembayaran',
        'confirmed'       => 'Terkonfirmasi',
        'approved'        => 'Terkonfirmasi',
        'in_use'          => 'Sedang Dipakai',
        'completed'       => 'Selesai',
        'cancelled'       => 'Dibatalkan',
    ];

    public function statusLabel(): string
    {
        return self::STATUS_LABEL[$this->status] ?? ucfirst(str_replace('_', ' ', $this->status));
    }

    // Booking yang sudah lunas & punya QR Pass
    public function hasPass(): bool
    {
        return $this->qr_token && in_array($this->status, ['confirmed', 'approved', 'in_use', 'completed']);
    }

    public function handoverChecklists()
    {
        return $this->hasMany(HandoverChecklist::class);
    }

    public function whatsappNotifications()
    {
        return $this->hasMany(WhatsappNotification::class);
    }

    // Booking yang masih memegang kendaraan pada rentang tanggal tertentu.
    // Tanggal di-parse dulu ke Carbon supaya formatnya sama dengan di database
    // (bug lama: "09:00" dibandingkan sebagai teks dengan "09:00:00" -> dianggap bentrok).
    public function scopeOverlapping($query, $pickup, $return)
    {
        // booking batal & selesai (unit sudah dikembalikan) tidak menghalangi jadwal lain
        return $query->whereNotIn('status', ['cancelled', 'completed'])
                     ->where('pickup_at', '<', Carbon::parse($return))
                     ->where('return_at', '>', Carbon::parse($pickup));
    }

    /**
     * Smart Slot Picker (KAN-9): daftar jam untuk satu kendaraan di satu tanggal.
     * Slot terkunci kalau (jam ambil s/d jam kembali) bentrok dengan booking lain,
     * atau jamnya sudah lewat.
     */
    public static function slotsFor(Vehicle $vehicle, string $date, int $days): array
    {
        $bookings = self::where('vehicle_id', $vehicle->id)
            ->whereNotIn('status', ['cancelled', 'completed'])
            ->where('return_at', '>', Carbon::parse($date)->startOfDay())
            ->get(['pickup_at', 'return_at']);

        $slots = [];
        foreach (self::SLOT_JAM as $jam) {
            $ambil   = Carbon::parse($date . ' ' . $jam);
            $kembali = $ambil->copy()->addDays($days);

            $alasan = null;
            if ($vehicle->status !== 'available') {
                $alasan = 'Unit sedang disewa';
            } elseif ($ambil->lessThanOrEqualTo(now())) {
                $alasan = 'Sudah lewat';
            } else {
                foreach ($bookings as $b) {
                    if ($b->pickup_at < $kembali && $b->return_at > $ambil) {
                        $alasan = 'Terisi';
                        break;
                    }
                }
            }

            $slots[] = [
                'time'      => $jam,
                'available' => $alasan === null,
                'reason'    => $alasan,
                'return_at' => $kembali->format('Y-m-d H:i'),
            ];
        }

        return $slots;
    }
}