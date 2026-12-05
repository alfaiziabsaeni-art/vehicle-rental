<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Payment;
use App\Models\Vehicle;
use App\Services\RentalAutomation;

// KAN-54: Dashboard ringkasan untuk admin
class AdminDashboardController extends Controller
{
    public function index()
    {
        RentalAutomation::autoCancel();

        $stats = [
            'kendaraan'      => Vehicle::count(),
            'tersedia'       => Vehicle::where('status', 'available')->count(),
            'disewa'         => Vehicle::where('status', 'rented')->count(),
            'jadwal_hari_ini'=> Appointment::whereIn('status', ['confirmed', 'approved', 'in_use'])
                                    ->whereDate('pickup_at', today())->count(),
            'perlu_dicek'    => Payment::where('status', 'pending')->where('gateway', 'manual')->count(),
            'pendapatan'     => Payment::where('status', 'paid')
                                    ->whereBetween('paid_at', [now()->startOfMonth(), now()->endOfMonth()])
                                    ->sum('amount'),
        ];

        $pembayaranPending = Payment::with('appointment.tenant', 'appointment.vehicle')
            ->where('status', 'pending')->where('gateway', 'manual')
            ->latest()->take(5)->get();

        $bookingTerbaru = Appointment::with('tenant', 'vehicle')->latest()->take(6)->get();

        return view('admin.dashboard', compact('stats', 'pembayaranPending', 'bookingTerbaru'));
    }
}