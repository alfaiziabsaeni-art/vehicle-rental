<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\HandoverChecklist;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

// KAN-60, KAN-61, KAN-62: Scan QR Pass, checklist serah-terima, riwayat (Field Worker)
class HandoverController extends Controller
{
    // Serah-terima apa yang bisa dilakukan untuk booking ini: pickup, return, atau tidak ada
    public static function nextType(Appointment $appointment): ?string
    {
        $sudah = $appointment->handoverChecklists->pluck('handover_type');

        if (in_array($appointment->status, ['confirmed', 'approved']) && ! $sudah->contains('pickup')) {
            return 'pickup';
        }

        if ($appointment->status === 'in_use' && ! $sudah->contains('return')) {
            return 'return';
        }

        return null;
    }

    // KAN-60: halaman scan QR (kamera HP) + input kode manual
    public function scanForm()
    {
        return view('fieldworker.scan');
    }

    public function scan(Request $request)
    {
        $request->validate(['token' => 'required|string|max:100'], ['token.required' => 'Scan QR atau ketik kode pass dulu.']);

        $token = trim($request->token);
        $appointment = Appointment::with('handoverChecklists')->where('qr_token', $token)->first();

        if (! $appointment) {
            return back()->withInput()->with('error', 'QR Pass tidak dikenal. Pastikan yang di-scan adalah QR Pass dari aplikasi Rent Vehicle.');
        }

        if (! self::nextType($appointment)) {
            return back()->withInput()->with('error',
                'Booking ' . $appointment->booking_code . ' berstatus "' . $appointment->statusLabel() . '", tidak ada serah-terima yang bisa diproses.');
        }

        return redirect()->route('fieldworker.handover.create', $appointment->id);
    }

    // KAN-61: form checklist serah-terima
    public function create($id)
    {
        $appointment = Appointment::with('tenant', 'vehicle', 'handoverChecklists')->findOrFail($id);
        $type = self::nextType($appointment);

        if (! $type) {
            return redirect()->route('fieldworker.appointments.index')
                ->with('error', 'Booking ' . $appointment->booking_code . ' tidak bisa diproses serah-terima.');
        }

        $pickup = $appointment->handoverChecklists->firstWhere('handover_type', 'pickup');

        return view('fieldworker.handover.create', compact('appointment', 'type', 'pickup'));
    }

    public function store(Request $request, $id)
    {
        $appointment = Appointment::with('vehicle', 'handoverChecklists')->findOrFail($id);
        $type = self::nextType($appointment);
        abort_unless($type, 422, 'Booking ini tidak bisa diproses serah-terima.');

        $data = $request->validate([
            'fuel_level'     => 'required|in:' . implode(',', array_keys(HandoverChecklist::FUEL)),
            'mirrors_ok'     => 'required|boolean',
            'body_ok'        => 'required|boolean',
            'notes'          => 'nullable|string|max:1000',
            'evidence_photo' => 'nullable|image|max:4096',
            'confirm'        => 'accepted',
        ], [
            'confirm.accepted' => 'Centang konfirmasi bahwa kondisi kendaraan sudah dicek bersama penyewa.',
        ]);

        $foto = null;
        if ($request->hasFile('evidence_photo')) {
            $foto = Storage::url($request->file('evidence_photo')->store('handover', 'public'));
        }

        DB::transaction(function () use ($appointment, $type, $data, $foto, $request) {
            HandoverChecklist::create([
                'appointment_id'     => $appointment->id,
                'field_worker_id'    => $request->user()->id,
                'handover_type'      => $type,
                'fuel_level'         => $data['fuel_level'],
                'mirrors_ok'         => $data['mirrors_ok'],
                'body_ok'            => $data['body_ok'],
                'notes'              => $data['notes'] ?? null,
                'evidence_photo_url' => $foto,
                'checked_at'         => now(),
            ]);

            // pengambilan -> sedang dipakai, unit disewa; pengembalian -> selesai, unit tersedia lagi
            $appointment->update(['status' => $type === 'pickup' ? 'in_use' : 'completed']);
            $appointment->vehicle->update(['status' => $type === 'pickup' ? 'rented' : 'available']);
        });

        $pesan = $type === 'pickup'
            ? 'Serah-terima pengambilan ' . $appointment->booking_code . ' tersimpan. Kendaraan sekarang dipakai penyewa.'
            : 'Pengembalian ' . $appointment->booking_code . ' tersimpan. Kendaraan tersedia lagi.';

        return redirect()->route('fieldworker.history')->with('success', $pesan);
    }

    // KAN-62: riwayat serah-terima
    public function history(Request $request)
    {
        $query = HandoverChecklist::with('appointment.tenant', 'appointment.vehicle', 'fieldWorker')->latest('checked_at');

        if ($request->get('milik') !== 'semua') {
            $query->where('field_worker_id', $request->user()->id);
        }

        if ($request->filled('type')) {
            $query->where('handover_type', $request->type);
        }

        $checklists = $query->get();

        return view('fieldworker.history', compact('checklists'));
    }
}