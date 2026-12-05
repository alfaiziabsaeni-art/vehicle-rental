@extends('layouts.app')

@section('title', 'Tambah Kendaraan')
@section('heading', 'Tambah Kendaraan')
@section('subheading', 'Isi data kendaraan baru yang akan muncul di katalog penyewa.')

@section('content')
    @include('tenant.partials.style')
    @include('admin.partials.style')

    <form method="POST" action="{{ route('admin.vehicles.store') }}" class="kotak">
        @csrf
        @include('admin.vehicles.form', ['vehicle' => null])

        <div class="aksi-form">
            <button type="submit" class="tombol tombol-hijau">Simpan</button>
            <a href="{{ route('admin.vehicles.index') }}" class="tombol tombol-putih">Batal</a>
        </div>
    </form>
@endsection