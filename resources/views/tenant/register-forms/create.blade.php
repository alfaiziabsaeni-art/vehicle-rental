@extends('layouts.app')

@section('title', 'Isi Form Registrasi')
@section('heading', 'Isi Form Registrasi')
@section('subheading', 'Kirim data pendaftaran sewa ke admin.')

@section('content')
    @include('tenant.partials.style')
    @include('admin.partials.style')

    <form method="POST" action="{{ route('register-forms.store') }}" class="kotak">
        @csrf

        <div class="isian-grid">
            <div class="isian">
                <label for="vehicle_id">Kendaraan</label>
                <select id="vehicle_id" name="vehicle_id" required>
                    <option value="">-- Pilih kendaraan --</option>
                    @foreach ($vehicles as $v)
                        <option value="{{ $v->id }}" @selected(old('vehicle_id', request('vehicle')) == $v->id)>{{ $v->name }} - Rp {{ number_format($v->price_per_day, 0, ',', '.') }}/hari</option>
                    @endforeach
                </select>
                @error('vehicle_id') <div class="salah">{{ $message }}</div> @enderror
            </div>
            <div class="isian">
                <label for="phone_number">Nomor HP / WhatsApp</label>
                <input type="text" id="phone_number" name="phone_number" value="{{ old('phone_number', request()->user()->phone) }}" placeholder="08xxxxxxxxxx" required>
                @error('phone_number') <div class="salah">{{ $message }}</div> @enderror
            </div>
            <div class="isian">
                <label for="appointment_date">Tanggal appointment</label>
                <input type="date" id="appointment_date" name="appointment_date" value="{{ old('appointment_date') }}" min="{{ now()->format('Y-m-d') }}" required>
                @error('appointment_date') <div class="salah">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="aksi-form">
            <button type="submit" class="tombol tombol-hijau">Kirim Form</button>
            <a href="{{ route('register-forms.index') }}" class="tombol tombol-putih">Batal</a>
        </div>
    </form>
@endsection