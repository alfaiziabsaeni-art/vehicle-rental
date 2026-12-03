<?php

namespace App\Http\Controllers;

use App\Models\Vehicle;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AdminVehicleController extends Controller
{
    public function index()
    {
        $vehicles = Vehicle::latest()->get();
        return view('admin.vehicles.index', compact('vehicles'));
    }

    public function create()
    {
        return view('admin.vehicles.create');
    }

    public function store(Request $request)
    {
        Vehicle::create($this->validated($request));

        return redirect()->route('admin.vehicles.index')
            ->with('success', 'Kendaraan berhasil ditambahkan.');
    }

    public function edit(Vehicle $vehicle)
    {
        return view('admin.vehicles.edit', compact('vehicle'));
    }

    public function update(Request $request, Vehicle $vehicle)
    {
        $vehicle->update($this->validated($request, $vehicle->id));

        return redirect()->route('admin.vehicles.index')
            ->with('success', 'Kendaraan berhasil diubah.');
    }

    public function destroy(Vehicle $vehicle)
    {
        // Appointment terkait ikut terhapus (cascade), jadi diblokir kalau sudah pernah dibooking
        if ($vehicle->appointments()->exists()) {
            return back()->with('error', 'Kendaraan sudah punya riwayat booking dan tidak bisa dihapus.');
        }

        $vehicle->delete();

        return redirect()->route('admin.vehicles.index')
            ->with('success', 'Kendaraan berhasil dihapus.');
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'name'          => 'required|string|max:255',
            'brand'         => 'required|string|max:100',
            'type'          => 'required|string|max:50',
            'plate_number'  => ['required', 'string', 'max:20', Rule::unique('vehicles', 'plate_number')->ignore($ignoreId)],
            'transmission'  => 'required|in:automatic,manual',
            'seats'         => 'required|integer|min:1|max:20',
            'price_per_day' => 'required|numeric|min:0',
            'status'        => 'required|in:available,rented',
            'image_url'     => 'nullable|url|max:255',
            'description'   => 'nullable|string',
        ]);
    }
}