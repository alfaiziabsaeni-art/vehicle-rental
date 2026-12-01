<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class PaymentController extends Controller
{
    // ===== TENANT =====
    public function index()
    {
        // DUMMY: nanti Payment::where('tenant_id', auth()->id())->get()
        $payments = $this->dummyPayments();
        return view('tenant.payments.index', compact('payments'));
    }

    public function create()
    {
        return view('tenant.payments.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'transaction_using' => 'required|in:transfer,cash,e-wallet',
        ]);

        // TODO DB: simpan dengan status 'pending' dan payment_date = now()
        return redirect()->route('payments.index')
            ->with('success', 'Pembayaran dikirim, menunggu persetujuan admin (dummy).');
    }

    public function receipt($id)
    {
        $payment = collect($this->dummyPayments())->firstWhere('id', (int) $id);
        abort_if(! $payment, 404);

        if ($payment['status'] !== 'approved') {
            return redirect()->route('payments.index')
                ->with('error', 'Struk hanya tersedia setelah pembayaran disetujui.');
        }

        return view('tenant.payments.receipt', compact('payment'));
    }

    // ===== ADMIN =====
    public function adminIndex()
    {
        $payments = $this->dummyPayments();
        return view('admin.payments.index', compact('payments'));
    }

    public function approve($id)
    {
        // TODO DB: status = 'approved'
        return redirect()->route('admin.payments.index')
            ->with('success', 'Pembayaran disetujui (dummy).');
    }

    public function reject($id)
    {
        // TODO DB: status = 'rejected'
        return redirect()->route('admin.payments.index')
            ->with('success', 'Pembayaran ditolak (dummy).');
    }

    private function dummyPayments(): array
    {
        return [
            ['id' => 1, 'tenant_id' => 1, 'transaction_using' => 'transfer', 'payment_date' => '2026-12-02 09:30', 'status' => 'approved'],
            ['id' => 2, 'tenant_id' => 2, 'transaction_using' => 'cash',     'payment_date' => '2026-12-02 11:00', 'status' => 'pending'],
            ['id' => 3, 'tenant_id' => 1, 'transaction_using' => 'e-wallet', 'payment_date' => '2026-12-03 15:20', 'status' => 'rejected'],
        ];
    }
}