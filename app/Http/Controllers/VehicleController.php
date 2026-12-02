<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Vehicle;
use Illuminate\Http\Request;

class VehicleController extends Controller
{
    public function index()
    {
        $vehicles = Vehicle::orderBy('name')->get();
        return view('tenant.vehicles.index', compact('vehicles'));
    }

    public function show($id)
    {
        $vehicle = Vehicle::findOrFail($id);
        return view('tenant.vehicles.show', compact('vehicle'));
    }

    // Cek ketersediaan. Tanggal opsional: ?pickup_at=...&return_at=...
    public function availability(Request $request)
    {
        $request->validate([
            'pickup_at' => 'nullable|date',
            'return_at' => 'nullable|date|after:pickup_at',
        ]);

        $vehicles = Vehicle::orderBy('name')->get();

        $busyIds = collect();
        if ($request->filled('pickup_at') && $request->filled('return_at')) {
            $busyIds = Appointment::overlapping($request->pickup_at, $request->return_at)
                ->pluck('vehicle_id')->unique();
        }

        $vehicles->each(function ($v) use ($busyIds) {
            $v->is_available = $v->status === 'available' && ! $busyIds->contains($v->id);
        });

        return view('vehicles.availability', compact('vehicles'));
    }
}