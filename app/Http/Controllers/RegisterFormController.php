<?php

namespace App\Http\Controllers;

use App\Models\RegisterForm;
use App\Models\Vehicle;
use Illuminate\Http\Request;

class RegisterFormController extends Controller
{
    // ===== TENANT =====
    public function index(Request $request)
    {
        $registerForms = RegisterForm::with('vehicle')
            ->where('tenant_id', $request->user()->id)
            ->latest()->get();

        return view('tenant.register-forms.index', compact('registerForms'));
    }

    public function create()
    {
        $vehicles = Vehicle::where('status', 'available')->orderBy('name')->get();
        return view('tenant.register-forms.create', compact('vehicles'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'vehicle_id'       => 'required|exists:vehicles,id',
            'phone_number'     => 'required|string|max:20',
            'appointment_date' => 'required|date|after_or_equal:today',
        ]);

        RegisterForm::create($data + ['tenant_id' => $request->user()->id]);

        return redirect()->route('register-forms.index')
            ->with('success', 'Form berhasil dikirim.');
    }

    // ===== ADMIN =====
    public function adminIndex()
    {
        $registerForms = RegisterForm::with(['tenant', 'vehicle'])->latest()->get();
        return view('admin.register-forms.index', compact('registerForms'));
    }

    public function edit($id)
    {
        $registerForm = RegisterForm::with(['tenant', 'vehicle'])->findOrFail($id);
        $vehicles = Vehicle::orderBy('name')->get();

        return view('admin.register-forms.edit', compact('registerForm', 'vehicles'));
    }

    public function update(Request $request, $id)
    {
        $data = $request->validate([
            'vehicle_id'       => 'required|exists:vehicles,id',
            'phone_number'     => 'required|string|max:20',
            'appointment_date' => 'required|date',
        ]);

        RegisterForm::findOrFail($id)->update($data);

        return redirect()->route('admin.register-forms.index')
            ->with('success', 'Form berhasil diubah.');
    }

    public function destroy($id)
    {
        RegisterForm::findOrFail($id)->delete();

        return redirect()->route('admin.register-forms.index')
            ->with('success', 'Form berhasil dihapus.');
    }
}