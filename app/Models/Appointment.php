<?php

namespace App\Models;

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

    // Booking yang masih memegang kendaraan pada rentang tanggal tertentu
    public function scopeOverlapping($query, $pickup, $return)
    {
        return $query->where('status', '!=', 'cancelled')
                     ->where('pickup_at', '<', $return)
                     ->where('return_at', '>', $pickup);
    }
}