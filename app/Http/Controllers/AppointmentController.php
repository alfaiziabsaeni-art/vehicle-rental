<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class AppointmentController extends Controller
{
    // ===== TENANT =====
    public function index()
    {
        // DUMMY: nanti Appointment::where('tenant_id', auth()->id())->get()
        $appointments = $this->dummyAppointments();
        return view('tenant.appointments.index', compact('appointments'));
    }

    public function create()
    {
        $vehicles = [
            ['id' => 1, 'name' => 'Avanza'],
            ['id' => 2, 'name' => 'Brio'],
        ];
        return view('tenant.appointments.create', compact('vehicles'));
    }

    // makeAppointment
    public function store(Request $request)
    {
        $request->validate([
            'vehicle_id'       => 'required|integer',
            'appointment_date' => 'required|date|after_or_equal:today',
        ]);

        // TODO DB: simpan dengan status 'scheduled'
        return redirect()->route('appointments.index')
            ->with('success', 'Appointment berhasil dibuat (dummy).');
    }

    // ===== ADMIN =====
    public function adminIndex()
    {
        $appointments = $this->dummyAppointments();
        return view('admin.appointments.index', compact('appointments'));
    }

    // ===== FIELD WORKER =====
    public function fieldWorkerIndex()
    {
        // DUMMY: nanti filter field_worker_id = auth()->id()
        $appointments = $this->dummyAppointments();
        return view('fieldworker.appointments.index', compact('appointments'));
    }

    // doAppointment
    public function complete($id)
    {
        // TODO DB: ubah status appointment jadi 'done'
        return redirect()->route('fieldworker.appointments.index')
            ->with('success', 'Appointment ditandai selesai (dummy).');
    }

    private function dummyAppointments(): array
    {
        return [
            ['id' => 1, 'tenant_id' => 1, 'tenant_name' => 'Budi', 'field_worker_id' => 3, 'vehicle_id' => 1, 'vehicle_name' => 'Avanza', 'appointment_date' => '2026-12-05 10:00', 'status' => 'scheduled'],
            ['id' => 2, 'tenant_id' => 2, 'tenant_name' => 'Sari', 'field_worker_id' => 3, 'vehicle_id' => 2, 'vehicle_name' => 'Brio',   'appointment_date' => '2026-12-06 14:00', 'status' => 'done'],
        ];
    }
}