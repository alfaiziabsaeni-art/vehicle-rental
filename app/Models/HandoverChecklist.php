<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

// KAN-61: checklist serah-terima kendaraan yang diisi petugas lapangan
class HandoverChecklist extends Model
{
    protected $fillable = [
        'appointment_id', 'field_worker_id', 'handover_type', 'fuel_level',
        'mirrors_ok', 'body_ok', 'notes', 'evidence_photo_url', 'checked_at',
    ];

    protected $casts = [
        'mirrors_ok' => 'boolean',
        'body_ok'    => 'boolean',
        'checked_at' => 'datetime',
    ];

    public const FUEL = ['empty' => 'Kosong', 'quarter' => '1/4', 'half' => '1/2', 'three_quarter' => '3/4', 'full' => 'Penuh'];
    public const TYPE = ['pickup' => 'Pengambilan', 'return' => 'Pengembalian'];

    public function appointment()
    {
        return $this->belongsTo(Appointment::class);
    }

    public function fieldWorker()
    {
        return $this->belongsTo(User::class, 'field_worker_id');
    }
}