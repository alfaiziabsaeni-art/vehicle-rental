<?php

namespace App\Http\Controllers;

class VehicleController extends Controller
{
    public function index()
    {
        // DUMMY: nanti diganti Vehicle::all()
        $vehicles = [
            ['id' => 1, 'name' => 'Avanza', 'type' => 'MPV',  'price_per_day' => 350000, 'status' => 'available'],
            ['id' => 2, 'name' => 'Brio',   'type' => 'City car', 'price_per_day' => 300000, 'status' => 'available'],
            ['id' => 3, 'name' => 'Xpander', 'type' => 'MPV', 'price_per_day' => 400000, 'status' => 'rented'],
        ];

        return view('tenant.vehicles.index', compact('vehicles'));
    }

    public function show($id)
    {
        // DUMMY: nanti diganti Vehicle::findOrFail($id)
        $vehicle = ['id' => $id, 'name' => 'Avanza', 'type' => 'MPV', 'price_per_day' => 350000, 'status' => 'available'];

        return view('tenant.vehicles.show', compact('vehicle'));
    }

    public function availability()
{
    // DUMMY: nanti Vehicle::select('id', 'name', 'status')->get()
    $vehicles = [
        ['id' => 1, 'name' => 'Avanza',  'status' => 'available'],
        ['id' => 2, 'name' => 'Brio',    'status' => 'available'],
        ['id' => 3, 'name' => 'Xpander', 'status' => 'rented'],
    ];
    return view('vehicles.availability', compact('vehicles'));
}
}