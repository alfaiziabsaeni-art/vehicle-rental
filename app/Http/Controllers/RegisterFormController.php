<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class RegisterFormController extends Controller
{
    // ===== TENANT =====
    public function index()
    {
        // DUMMY: nanti RegisterForm::where('tenant_id', auth()->id())->get()
        $registerForms = $this->dummyForms();
        return view('tenant.register-forms.index', compact('registerForms'));
    }

    public function create()
    {
        // DUMMY: nanti Vehicle::where('status', 'available')->get()
        $vehicles = [
            ['id' => 1, 'name' => 'Avanza', 'price_per_day' => 350000],
            ['id' => 2, 'name' => 'Brio',   'price_per_day' => 300000],
        ];
        return view('tenant.register-forms.create', compact('vehicles'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'vehicle_id'       => 'required|integer',
            'phone_number'     => 'required|string|max:20',
            'appointment_date' => 'required|date|after_or_equal:today',
        ]);

        // TODO DB: simpan dengan tenant_id = $request->user()->id
        // dan tenant_name = $request->user()->name

        return redirect()->route('register-forms.index')
            ->with('success', 'Form berhasil dikirim (dummy).');
    }

    // ===== ADMIN =====
    public function adminIndex()
    {
        $registerForms = $this->dummyForms();
        return view('admin.register-forms.index', compact('registerForms'));
    }

    public function edit($id)
    {
        $registerForm = collect($this->dummyForms())->firstWhere('id', (int) $id);
        abort_if(! $registerForm, 404);

        return view('admin.register-forms.edit', compact('registerForm'));
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'tenant_name'      => 'required|string|max:100',
            'phone_number'     => 'required|string|max:20',
            'vehicle_id'       => 'required|integer',
            'appointment_date' => 'required|date',
        ]);

        return redirect()->route('admin.register-forms.index')
            ->with('success', 'Form berhasil diubah (dummy).');
    }

    public function destroy($id)
    {
        return redirect()->route('admin.register-forms.index')
            ->with('success', 'Form berhasil dihapus (dummy).');
    }

    private function dummyForms(): array
    {
        return [
            ['id' => 1, 'tenant_id' => 1, 'vehicle_id' => 1, 'tenant_name' => 'Budi', 'vehicle_name' => 'Avanza', 'phone_number' => '081234567890', 'appointment_date' => '2026-12-05 10:00'],
            ['id' => 2, 'tenant_id' => 2, 'vehicle_id' => 2, 'tenant_name' => 'Sari', 'vehicle_name' => 'Brio',   'phone_number' => '081298765432', 'appointment_date' => '2026-12-06 14:00'],
        ];
    }
}