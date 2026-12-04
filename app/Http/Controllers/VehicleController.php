<?php

namespace App\Http\Controllers;

use App\Models\Appointment;
use App\Models\Vehicle;
use Illuminate\Http\Request;

class VehicleController extends Controller
{
    // KAN-7: katalog + filter & pencarian
    // contoh: /vehicles?q=toyota&type=MPV&transmission=automatic&status=available&sort=harga_murah
    public function index(Request $request)
    {
        $query = Vehicle::query();

        // Pencarian nama / merk / plat
        if ($request->filled('q')) {
            $kata = '%' . $request->q . '%';
            $query->where(function ($q) use ($kata) {
                $q->where('name', 'like', $kata)
                  ->orWhere('brand', 'like', $kata)
                  ->orWhere('plate_number', 'like', $kata);
            });
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('transmission')) {
            $query->where('transmission', $request->transmission);
        }

        if ($request->filled('seats')) {
            $query->where('seats', '>=', (int) $request->seats);
        }

        if ($request->status === 'available') {
            $query->where('status', 'available');
        }

        // Urutan
        if ($request->sort === 'harga_murah') {
            $query->orderBy('price_per_day');
        } elseif ($request->sort === 'harga_mahal') {
            $query->orderByDesc('price_per_day');
        } else {
            $query->orderBy('name');
        }

        $vehicles = $query->get();

        // Pilihan untuk dropdown filter diambil dari data yang ada
        $types         = Vehicle::select('type')->distinct()->orderBy('type')->pluck('type');
        $transmissions = Vehicle::select('transmission')->distinct()->orderBy('transmission')->pluck('transmission');
        $totalSemua    = Vehicle::count();

        return view('tenant.vehicles.index', compact('vehicles', 'types', 'transmissions', 'totalSemua'));
    }

    public function show($id)
    {
        $vehicle = Vehicle::findOrFail($id);
        return view('tenant.vehicles.show', compact('vehicle'));
    }

    // Cek ketersediaan. Tanggal opsional: ?pickup_at=...&return_at=...
    public function availability(Request $request)
    {
        $request->validate([
            'pickup_at' => 'nullable|date',
            'return_at' => 'nullable|date|after:pickup_at',
        ]);

        $vehicles = Vehicle::orderBy('name')->get();

        $busyIds = collect();
        if ($request->filled('pickup_at') && $request->filled('return_at')) {
            $busyIds = Appointment::overlapping($request->pickup_at, $request->return_at)
                ->pluck('vehicle_id')->unique();
        }

        $vehicles->each(function ($v) use ($busyIds) {
            $v->is_available = $v->status === 'available' && ! $busyIds->contains($v->id);
        });

        return view('vehicles.availability', compact('vehicles'));
    }
}