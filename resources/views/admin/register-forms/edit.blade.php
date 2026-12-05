@extends('layouts.app')

@section('title', 'Ubah Form Registrasi')
@section('heading', 'Ubah Form Registrasi')
@section('subheading', 'Dikirim oleh ' . $registerForm->tenant->name . ' pada ' . $registerForm->created_at->format('d/m/Y H:i'))

@section('content')
    @include('tenant.partials.style')
    @include('admin.partials.style')

    <form method="POST" action="{{ route('admin.register-forms.update', $registerForm->id) }}" class="kotak">
        @csrf
        @method('PUT')

        <div class="isian-grid">
            <div class="isian">
                <label>Penyewa</label>
                <input type="text" value="{{ $registerForm->tenant->name }} ({{ $registerForm->tenant->email }})" disabled>
            </div>
            <div class="isian">
                <label for="vehicle_id">Kendaraan</label>
                <select id="vehicle_id" name="vehicle_id" required>
                    @foreach ($vehicles as $v)
                        <option value="{{ $v->id }}" @selected(old('vehicle_id', $registerForm->vehicle_id) == $v->id)>{{ $v->name }} ({{ $v->plate_number }})</option>
                    @endforeach
                </select>
                @error('vehicle_id') <div class="salah">{{ $message }}</div> @enderror
            </div>
            <div class="isian">
                <label for="phone_number">Nomor HP</label>
                <input type="text" id="phone_number" name="phone_number" value="{{ old('phone_number', $registerForm->phone_number) }}" required>
                @error('phone_number') <div class="salah">{{ $message }}</div> @enderror
            </div>
            <div class="isian">
                <label for="appointment_date">Tanggal appointment</label>
                <input type="date" id="appointment_date" name="appointment_date" value="{{ old('appointment_date', $registerForm->appointment_date->format('Y-m-d')) }}" required>
                @error('appointment_date') <div class="salah">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="aksi-form">
            <button type="submit" class="tombol tombol-hijau">Simpan Perubahan</button>
            <a href="{{ route('admin.register-forms.index') }}" class="tombol tombol-putih">Batal</a>
        </div>
    </form>
@endsection