<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Services\WhatsAppService;
use Illuminate\Http\Request;

// KAN-14: Digital QR Pass Card untuk tenant
class PassController extends Controller
{
    // Daftar QR Pass milik tenant (booking yang sudah lunas)
    public function index(Request $request)
    {
        $appointments = Appointment::with('vehicle')
            ->where('tenant_id', $request->user()->id)
            ->whereNotNull('qr_token')
            ->whereIn('status', ['confirmed', 'approved', 'in_use', 'completed'])
            ->orderByDesc('pickup_at')
            ->get();

        return view('tenant.passes.index', compact('appointments'));
    }

    // Satu QR Pass (tampilan boarding pass)
    public function show(Request $request, $id)
    {
        $appointment = Appointment::with('vehicle', 'tenant', 'payments')
            ->where('tenant_id', $request->user()->id)
            ->findOrFail($id);

        if (! $appointment->hasPass()) {
            return redirect()->route('appointments.index')
                ->with('error', 'QR Pass hanya tersedia setelah pembayaran lunas.');
        }

        $payment = $appointment->payments->where('status', 'paid')->sortByDesc('id')->first();

        return view('tenant.passes.show', compact('appointment', 'payment'));
    }

    // Kirim ulang QR Pass ke WhatsApp
    public function resend(Request $request, $id)
    {
        $appointment = Appointment::with('vehicle', 'tenant')
            ->where('tenant_id', $request->user()->id)
            ->findOrFail($id);

        abort_unless($appointment->hasPass(), 404);

        if (! $appointment->tenant->phone) {
            return back()->with('error', 'Nomor WhatsApp belum diisi. Isi dulu di halaman Profil.');
        }

        WhatsAppService::paymentApproved($appointment);

        return back()->with('success', 'QR Pass dikirim ulang ke WhatsApp ' . $appointment->tenant->phone . '.');
    }
}