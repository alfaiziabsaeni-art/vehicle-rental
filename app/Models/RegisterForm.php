<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RegisterForm extends Model
{
    protected $fillable = ['tenant_id', 'vehicle_id', 'phone_number', 'appointment_date'];

    protected $casts = ['appointment_date' => 'datetime'];

    public function tenant()
    {
        return $this->belongsTo(User::class, 'tenant_id');
    }

    public function vehicle()
    {
        return $this->belongsTo(Vehicle::class);
    }
}