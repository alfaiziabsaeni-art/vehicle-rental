@extends('layouts.app')

@section('title', 'Ubah Kendaraan')
@section('heading', 'Ubah Kendaraan')
@section('subheading', $vehicle->name . ' · ' . $vehicle->plate_number)

@section('content')
    @include('tenant.partials.style')
    @include('admin.partials.style')

    <form method="POST" action="{{ route('admin.vehicles.update', $vehicle) }}" class="kotak">
        @csrf
        @method('PUT')
        @include('admin.vehicles.form', ['vehicle' => $vehicle])

        <div class="aksi-form">
            <button type="submit" class="tombol tombol-hijau">Simpan Perubahan</button>
            <a href="{{ route('admin.vehicles.index') }}" class="tombol tombol-putih">Batal</a>
        </div>
    </form>
@endsection