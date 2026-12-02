<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Vehicle extends Model
{
    protected $fillable = [
        'name', 'brand', 'type', 'plate_number', 'transmission',
        'seats', 'price_per_day', 'status', 'image_url', 'description',
    ];

    public function appointments()
    {
        return $this->hasMany(Appointment::class);
    }
}