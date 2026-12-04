<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use App\Services\RentalAutomation;

class AppointmentController extends Controller
{
    // ===== TENANT =====

    // KAN-15: Riwayat sewa (My Bookings)
    public function index(Request $request)
    {
        RentalAutomation::autoCancel();
        $appointments = Appointment::with(['vehicle', 'payments'])
            ->where('tenant_id', $request->user()->id)
            ->latest()->get();

        return view('tenant.appointments.index', compact('appointments'));
    }

    // KAN-10: Form booking
    public function create(Request $request)
    {
        $vehicles = Vehicle::where('status', 'available')->orderBy('name')->get();
        $selectedVehicleId = $request->query('vehicle_id', optional($vehicles->first())->id);

        return view('tenant.appointments.create', compact('vehicles', 'selectedVehicleId'));
    }

    // KAN-9: Smart Slot Picker -> data slot jam (JSON) untuk satu kendaraan & tanggal
    // contoh: /appointments/slots?vehicle_id=1&date=2026-12-10&days=2
    public function slots(Request $request)
    {
        $request->validate([
            'vehicle_id' => 'required|exists:vehicles,id',
            'date'       => 'required|date',
            'days'       => 'required|integer|min:1|max:30',
        ]);

        RentalAutomation::autoCancel();
        $vehicle = Vehicle::findOrFail($request->vehicle_id);

        // jadwal yang sudah terisi (untuk ditampilkan sebagai info)
        $booked = Appointment::where('vehicle_id', $vehicle->id)
            ->where('status', '!=', 'cancelled')
            ->where('return_at', '>', now())
            ->orderBy('pickup_at')
            ->get()
            ->map(fn ($a) => [
                'from' => $a->pickup_at->format('d/m/Y H:i'),
                'to'   => $a->return_at->format('d/m/Y H:i'),
            ]);

        return response()->json([
            'price_per_day' => (float) $vehicle->price_per_day,
            'slots'         => Appointment::slotsFor($vehicle, $request->date, (int) $request->days),
            'booked'        => $booked,
        ]);
    }

    // makeAppointment
    public function store(Request $request)
    {
        // Form Smart Slot Picker mengirim tanggal + jam + lama sewa,
        // diubah dulu jadi pickup_at & return_at.
        if ($request->filled('pickup_date')) {
            $request->validate([
                'pickup_date' => 'required|date|after_or_equal:today',
                'pickup_time' => 'required|in:' . implode(',', Appointment::SLOT_JAM),
                'days'        => 'required|integer|min:1|max:30',
            ], [
                'pickup_time.required' => 'Pilih jam serah-terima terlebih dahulu.',
            ]);

            $ambil = Carbon::parse($request->pickup_date . ' ' . $request->pickup_time);
            $request->merge([
                'pickup_at' => $ambil->format('Y-m-d H:i:s'),
                'return_at' => $ambil->copy()->addDays((int) $request->days)->format('Y-m-d H:i:s'),
            ]);
        }

        $data = $request->validate([
            'vehicle_id' => 'required|exists:vehicles,id',
            'pickup_at'  => 'required|date|after_or_equal:today',
            'return_at'  => 'required|date|after:pickup_at',
        ]);

        $pickup = Carbon::parse($data['pickup_at']);
        $return = Carbon::parse($data['return_at']);

        if ($pickup->lessThanOrEqualTo(now())) {
            return back()->withInput()->withErrors(['pickup_at' => 'Jam ambil sudah lewat, pilih jam lain.']);
        }

        RentalAutomation::autoCancel();
        $vehicle = Vehicle::findOrFail($data['vehicle_id']);

        $bentrok = $vehicle->status !== 'available'
            || Appointment::overlapping($pickup, $return)
                ->where('vehicle_id', $vehicle->id)->exists();

        if ($bentrok) {
            return back()->withInput()
                ->withErrors(['vehicle_id' => 'Kendaraan tidak tersedia pada tanggal tersebut.']);
        }

        $days = max(1, (int) ceil($pickup->diffInHours($return) / 24));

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
            ->with('success', 'Booking dibuat. Selesaikan pembayaran sebelum waktu habis.');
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