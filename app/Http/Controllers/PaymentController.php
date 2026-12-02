<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PaymentController extends Controller
{
    // ===== TENANT =====
    public function index(Request $request)
    {
        $payments = Payment::with('appointment.vehicle')
            ->whereHas('appointment', fn ($q) => $q->where('tenant_id', $request->user()->id))
            ->latest()->get();

        return view('tenant.payments.index', compact('payments'));
    }

    // Halaman bayar: /payments/create?appointment_id=1
    public function create(Request $request)
    {
        $appointment = Appointment::with('vehicle')
            ->where('tenant_id', $request->user()->id)
            ->where('status', 'pending_payment')
            ->findOrFail($request->query('appointment_id'));

        return view('tenant.payments.create', compact('appointment'));
    }

    public function store(Request $request)
    {
        $request->validate(['appointment_id' => 'required|exists:appointments,id']);

        $appointment = Appointment::where('tenant_id', $request->user()->id)
            ->where('status', 'pending_payment')
            ->findOrFail($request->appointment_id);

        if ($appointment->payments()->where('status', 'pending')->exists()) {
            return redirect()->route('payments.index')
                ->with('error', 'Pembayaran untuk booking ini sudah dikirim dan menunggu persetujuan admin.');
        }

        Payment::create([
            'appointment_id'   => $appointment->id,
            'gateway'          => 'manual',
            'gateway_order_id' => 'PAY-' . $appointment->booking_code . '-' . now()->timestamp,
            'amount'           => $appointment->total_price,
            'status'           => 'pending',
            'expires_at'       => now()->addDay(),
        ]);

        return redirect()->route('payments.index')
            ->with('success', 'Pembayaran dikirim, menunggu persetujuan admin.');
    }

    public function receipt(Request $request, $id)
    {
        $payment = Payment::with('appointment.vehicle', 'appointment.tenant')
            ->whereHas('appointment', fn ($q) => $q->where('tenant_id', $request->user()->id))
            ->findOrFail($id);

        if ($payment->status !== 'paid') {
            return redirect()->route('payments.index')
                ->with('error', 'Struk hanya tersedia setelah pembayaran disetujui.');
        }

        return view('tenant.payments.receipt', compact('payment'));
    }

    // ===== ADMIN =====
    public function adminIndex()
    {
        $payments = Payment::with('appointment.tenant', 'appointment.vehicle')->latest()->get();
        return view('admin.payments.index', compact('payments'));
    }

    public function approve($id)
    {
        $payment = Payment::where('status', 'pending')->findOrFail($id);

        DB::transaction(function () use ($payment) {
            $payment->update(['status' => 'paid', 'paid_at' => now()]);
            $payment->appointment->update([
                'status'       => 'confirmed',
                'qr_token'     => (string) Str::uuid(),
                'qr_issued_at' => now(),
            ]);
        });

        return redirect()->route('admin.payments.index')
            ->with('success', 'Pembayaran disetujui.');
    }

    public function reject($id)
    {
        $payment = Payment::where('status', 'pending')->findOrFail($id);
        $payment->update(['status' => 'rejected']);

        return redirect()->route('admin.payments.index')
            ->with('success', 'Pembayaran ditolak.');
    }
}