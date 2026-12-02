<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AppointmentController extends Controller
{
    // ===== TENANT =====
    public function index(Request $request)
    {
        $appointments = Appointment::with(['vehicle', 'payments'])
            ->where('tenant_id', $request->user()->id)
            ->latest()->get();

        return view('tenant.appointments.index', compact('appointments'));
    }

    public function create(Request $request)
    {
        $vehicles = Vehicle::where('status', 'available')->orderBy('name')->get();
        $selectedVehicleId = $request->query('vehicle_id');

        return view('tenant.appointments.create', compact('vehicles', 'selectedVehicleId'));
    }

    // makeAppointment
    public function store(Request $request)
    {
        $data = $request->validate([
            'vehicle_id' => 'required|exists:vehicles,id',
            'pickup_at'  => 'required|date|after_or_equal:today',
            'return_at'  => 'required|date|after:pickup_at',
        ]);

        $vehicle = Vehicle::findOrFail($data['vehicle_id']);

        $bentrok = $vehicle->status !== 'available'
            || Appointment::overlapping($data['pickup_at'], $data['return_at'])
                ->where('vehicle_id', $vehicle->id)->exists();

        if ($bentrok) {
            return back()->withInput()
                ->withErrors(['vehicle_id' => 'Kendaraan tidak tersedia pada tanggal tersebut.']);
        }

        $pickup = Carbon::parse($data['pickup_at']);
        $return = Carbon::parse($data['return_at']);
        $days   = max(1, (int) ceil($pickup->diffInHours($return) / 24));

        $appointment = Appointment::create([
            'booking_code' => 'BK-' . strtoupper(Str::random(8)),
            'tenant_id'    => $request->user()->id,
            'vehicle_id'   => $vehicle->id,
            'pickup_at'    => $pickup,
            'return_at'    => $return,
            'total_price'  => $days * $vehicle->price_per_day,
            'status'       => 'pending_payment',
        ]);

        return redirect()->route('payments.create', ['appointment_id' => $appointment->id])
            ->with('success', 'Appointment dibuat. Silakan lanjut ke pembayaran.');
    }

    // ===== ADMIN =====
    public function adminIndex()
    {
        $appointments = Appointment::with(['tenant', 'vehicle', 'payments'])->latest()->get();
        return view('admin.appointments.index', compact('appointments'));
    }

    // ===== FIELD WORKER =====
    public function fieldWorkerIndex()
    {
        $appointments = Appointment::with(['tenant', 'vehicle'])
            ->whereIn('status', ['confirmed', 'completed'])
            ->orderBy('pickup_at')->get();

        return view('fieldworker.appointments.index', compact('appointments'));
    }

    // doAppointment (serah terima kendaraan)
    public function complete($id)
    {
        $appointment = Appointment::where('status', 'confirmed')->findOrFail($id);
        $appointment->update(['status' => 'completed']);

        return redirect()->route('fieldworker.appointments.index')
            ->with('success', 'Appointment ditandai selesai.');
    }
}