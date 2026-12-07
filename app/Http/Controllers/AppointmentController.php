<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Vehicle;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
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
            throw ValidationException::withMessages(['pickup_at' => 'Jam ambil sudah lewat, pilih jam lain.']);
        }

        RentalAutomation::autoCancel();
        $vehicle = Vehicle::findOrFail($data['vehicle_id']);

        $bentrok = $vehicle->status !== 'available'
            || Appointment::overlapping($pickup, $return)
                ->where('vehicle_id', $vehicle->id)->exists();

        if ($bentrok) {
            throw ValidationException::withMessages(['vehicle_id' => 'Kendaraan tidak tersedia pada tanggal tersebut.']);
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

    // KAN-55: kelola appointment (filter status, cari kode/nama, tanggal ambil)
    public function adminIndex(Request $request)
    {
        RentalAutomation::autoCancel();

        $query = Appointment::with(['tenant', 'vehicle', 'payments'])->latest();

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('q')) {
            $kata = '%' . $request->q . '%';
            $query->where(function ($q) use ($kata) {
                $q->where('booking_code', 'like', $kata)
                  ->orWhereHas('tenant', fn ($t) => $t->where('name', 'like', $kata))
                  ->orWhereHas('vehicle', fn ($v) => $v->where('name', 'like', $kata));
            });
        }

        if ($request->filled('date')) {
            $query->whereDate('pickup_at', $request->date);
        }

        $appointments = $query->get();
        $statuses = Appointment::STATUS_LABEL;

        return view('admin.appointments.index', compact('appointments', 'statuses'));
    }

    // Admin membatalkan booking yang belum dipakai
    public function cancel($id)
    {
        $appointment = Appointment::with('payments')->findOrFail($id);

        if (! in_array($appointment->status, ['pending_payment', 'confirmed', 'approved'])) {
            return back()->with('error', 'Booking ' . $appointment->booking_code . ' sudah ' . strtolower($appointment->statusLabel()) . ' dan tidak bisa dibatalkan.');
        }

        $appointment->update(['status' => 'cancelled']);
        $appointment->payments()->whereIn('status', ['unpaid', 'pending'])->update(['status' => 'failed']);

        return back()->with('success', 'Booking ' . $appointment->booking_code . ' dibatalkan.');
    }

    // ===== FIELD WORKER =====

    // KAN-59: jadwal serah-terima (pengambilan & pengembalian)
    public function fieldWorkerIndex(Request $request)
    {
        $hariIni = $request->get('tampil', 'hari-ini') === 'hari-ini';

        $ambil = Appointment::with(['tenant', 'vehicle', 'handoverChecklists'])
            ->whereIn('status', ['confirmed', 'approved'])
            ->when($hariIni, fn ($q) => $q->whereDate('pickup_at', '<=', today()))
            ->orderBy('pickup_at')->get();

        $kembali = Appointment::with(['tenant', 'vehicle', 'handoverChecklists'])
            ->where('status', 'in_use')
            ->when($hariIni, fn ($q) => $q->whereDate('return_at', '<=', today()))
            ->orderBy('return_at')->get();

        return view('fieldworker.appointments.index', compact('ambil', 'kembali', 'hariIni'));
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