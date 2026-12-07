<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use App\Services\MidtransService;
use App\Services\RentalAutomation;
use App\Services\WhatsAppService;

class PaymentController extends Controller
{
    // ===== TENANT =====

    // KAN-13: daftar pembayaran saya
    public function index(Request $request)
    {
        RentalAutomation::autoCancel();

        $payments = Payment::with('appointment.vehicle')
            ->whereHas('appointment', fn ($q) => $q->where('tenant_id', $request->user()->id))
            ->latest()->get();

        return view('tenant.payments.index', compact('payments'));
    }

    // KAN-11: halaman checkout + sticky countdown. /payments/create?appointment_id=1
    public function create(Request $request)
    {
        RentalAutomation::autoCancel();

        $appointment = Appointment::with('vehicle', 'tenant', 'payments')
            ->where('tenant_id', $request->user()->id)
            ->findOrFail($request->query('appointment_id'));

        if ($appointment->status !== 'pending_payment') {
            $payment = $appointment->payments->sortByDesc('id')->first();
            $pesan = $appointment->status === 'cancelled'
                ? 'Booking ' . $appointment->booking_code . ' sudah dibatalkan karena batas waktu pembayaran habis.'
                : 'Booking ' . $appointment->booking_code . ' sudah dibayar.';

            return $payment
                ? redirect()->route('payments.show', $payment->id)->with('warning', $pesan)
                : redirect()->route('appointments.index')->with('warning', $pesan);
        }

        $payment = $this->getOrCreatePayment($appointment);

        // Tenant sudah kirim konfirmasi bayar manual -> tinggal tunggu admin
        if ($payment->gateway === 'manual' && $payment->status === 'pending') {
            return redirect()->route('payments.show', $payment->id);
        }

        return view('tenant.payments.create', [
            'appointment' => $appointment,
            'payment'     => $payment,
            'snapJsUrl'   => MidtransService::snapJsUrl(),
            'clientKey'   => config('services.midtrans.client_key'),
        ]);
    }

    // Satu booking = satu tagihan aktif. Kalau belum ada, buat baru dengan batas waktu.
    private function getOrCreatePayment(Appointment $appointment): Payment
    {
        $payment = $appointment->payments()
            ->whereIn('status', ['unpaid', 'pending'])
            ->latest('id')->first();

        if (! $payment) {
            $menit = (int) config('services.payment.expiry_minutes', 30);

            $payment = Payment::create([
                'appointment_id'   => $appointment->id,
                'gateway'          => MidtransService::enabled() ? 'midtrans' : 'manual',
                'gateway_order_id' => 'PAY-' . $appointment->booking_code . '-' . now()->timestamp,
                'amount'           => $appointment->total_price,
                'status'           => MidtransService::enabled() ? 'pending' : 'unpaid',
                'expires_at'       => now()->addMinutes($menit),
            ]);

            WhatsAppService::bookingCreated($appointment, $payment->expires_at);
        }

        // Tagihan midtrans tapi key Midtrans belum diisi -> pakai pembayaran manual
        if ($payment->gateway === 'midtrans' && ! MidtransService::enabled()) {
            $payment->update(['gateway' => 'manual', 'status' => 'unpaid']);
        }

        // KAN-12: minta snap token ke Midtrans sekali saja
        if ($payment->gateway === 'midtrans' && ! $payment->snap_token) {
            try {
                $snap = MidtransService::createTransaction($payment);
                $payment->update(['snap_token' => $snap['token'], 'payment_url' => $snap['redirect_url']]);
            } catch (\Throwable $e) {
                Log::error('Midtrans gagal: ' . $e->getMessage());
                // fallback: tetap bisa bayar manual (transfer + konfirmasi admin)
                $payment->update(['gateway' => 'manual', 'status' => 'unpaid']);
                session()->flash('warning', 'Payment gateway sedang tidak bisa dihubungi, pakai pembayaran manual dulu.');
            }
        }

        return $payment;
    }

    // Pembayaran manual: tenant klik "Saya sudah transfer" -> menunggu persetujuan admin
    public function store(Request $request)
    {
        $request->validate(['appointment_id' => 'required|exists:appointments,id']);

        RentalAutomation::autoCancel();

        $appointment = Appointment::where('tenant_id', $request->user()->id)
            ->where('status', 'pending_payment')
            ->findOrFail($request->appointment_id);

        if ($appointment->payments()->where('status', 'pending')->where('gateway', 'manual')->exists()) {
            return redirect()->route('payments.index')
                ->with('error', 'Pembayaran untuk booking ini sudah dikirim dan menunggu persetujuan admin.');
        }

        $payment = $this->getOrCreatePayment($appointment);

        if (! $payment->isPayable()) {
            return redirect()->route('payments.show', $payment->id)
                ->with('error', 'Batas waktu pembayaran sudah habis.');
        }

        $payment->update(['status' => 'pending', 'gateway' => 'manual']);

        return redirect()->route('payments.show', $payment->id)
            ->with('success', 'Konfirmasi pembayaran dikirim, menunggu persetujuan admin.');
    }

    // KAN-13: halaman status satu pembayaran
    public function show(Request $request, $id)
    {
        RentalAutomation::autoCancel();

        $payment = Payment::with('appointment.vehicle')
            ->whereHas('appointment', fn ($q) => $q->where('tenant_id', $request->user()->id))
            ->findOrFail($id);

        return view('tenant.payments.show', compact('payment'));
    }

    // KAN-12: cek status ke Midtrans (berguna di localhost karena webhook tidak bisa masuk)
    public function checkStatus(Request $request, $id)
    {
        $payment = Payment::with('appointment')
            ->whereHas('appointment', fn ($q) => $q->where('tenant_id', $request->user()->id))
            ->findOrFail($id);

        if ($payment->gateway === 'midtrans' && MidtransService::enabled()) {
            try {
                MidtransService::applyStatus($payment, MidtransService::getStatus($payment->gateway_order_id));
            } catch (\Throwable $e) {
                return back()->with('error', 'Gagal cek status ke Midtrans.');
            }
        }

        return redirect()->route('payments.show', $payment->id)->with('success', 'Status pembayaran diperbarui.');
    }

    // KAN-12: webhook notifikasi dari Midtrans (Payment Notification URL)
    public function midtransNotification(Request $request)
    {
        $data = $request->all();

        if (! MidtransService::validSignature($data)) {
            return response()->json(['message' => 'Signature tidak valid'], 403);
        }

        $payment = Payment::where('gateway_order_id', $data['order_id'] ?? '')->first();
        if (! $payment) {
            return response()->json(['message' => 'Order tidak ditemukan'], 404);
        }

        MidtransService::applyStatus($payment, $data);

        return response()->json(['message' => 'OK']);
    }

    // Link struk lama diarahkan ke QR Pass (KAN-14)
    public function receipt(Request $request, $id)
    {
        $payment = Payment::with('appointment')
            ->whereHas('appointment', fn ($q) => $q->where('tenant_id', $request->user()->id))
            ->findOrFail($id);

        if ($payment->status !== 'paid') {
            return redirect()->route('payments.show', $payment->id)
                ->with('error', 'Struk hanya tersedia setelah pembayaran disetujui.');
        }

        return redirect()->route('passes.show', $payment->appointment_id);
    }

    // KAN-57: transaksi + approve/reject. ?status=perlu-dicek (default) | lunas | semua
    public function adminIndex(Request $request)
    {
        RentalAutomation::autoCancel();

        $filter = $request->get('status', 'perlu-dicek');
        $query = Payment::with('appointment.tenant', 'appointment.vehicle')->latest();

        if ($filter === 'perlu-dicek') {
            $query->where('status', 'pending')->where('gateway', 'manual');
        } elseif ($filter === 'lunas') {
            $query->where('status', 'paid');
        }

        $payments = $query->get();
        $jumlahPerluDicek = Payment::where('status', 'pending')->where('gateway', 'manual')->count();

        return view('admin.payments.index', compact('payments', 'filter', 'jumlahPerluDicek'));
    }

    public function approve($id)
    {
        // hanya transfer manual; pembayaran Midtrans dikonfirmasi otomatis lewat webhook
        $payment = Payment::where('status', 'pending')->where('gateway', 'manual')->findOrFail($id);

        // lunas -> booking confirmed, QR Pass terbit, WA terkirim ke tenant
        $payment->markPaid();

        return redirect()->route('admin.payments.index')
            ->with('success', 'Pembayaran disetujui.');
    }

    public function reject($id)
    {
        $payment = Payment::where('status', 'pending')->where('gateway', 'manual')->findOrFail($id);
        $payment->update(['status' => 'rejected']);

        return redirect()->route('admin.payments.index')
            ->with('success', 'Pembayaran ditolak.');
    }
}