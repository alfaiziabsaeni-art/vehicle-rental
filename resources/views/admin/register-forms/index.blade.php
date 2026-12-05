@extends('layouts.app')

@section('title', 'Form Registrasi')
@section('heading', 'Daftar Form Registrasi')
@section('subheading', 'Form pendaftaran sewa yang dikirim penyewa.')

@section('content')
    @include('tenant.partials.style')
    @include('admin.partials.style')

    @if ($registerForms->isEmpty())
        <div class="kosong">Belum ada form registrasi yang masuk.</div>
    @else
        <div class="kotak">
            <table class="tabel">
                <thead>
                    <tr><th>Dikirim</th><th>Penyewa</th><th>No. HP</th><th>Kendaraan</th><th>Tanggal appointment</th><th></th></tr>
                </thead>
                <tbody>
                    @foreach ($registerForms as $f)
                        <tr>
                            <td data-label="Dikirim">{{ $f->created_at->format('d/m/Y H:i') }}</td>
                            <td data-label="Penyewa"><b>{{ $f->tenant->name }}</b><div class="teks-abu">{{ $f->tenant->email }}</div></td>
                            <td data-label="No. HP">{{ $f->phone_number }}</td>
                            <td data-label="Kendaraan">{{ $f->vehicle->name }}</td>
                            <td data-label="Tanggal appointment">{{ $f->appointment_date->format('d/m/Y') }}</td>
                            <td data-label="">
                                <div class="aksi-tabel">
                                    <a href="{{ route('admin.register-forms.edit', $f->id) }}" class="tombol tombol-putih tombol-kecil">Ubah</a>
                                    <form method="POST" action="{{ route('admin.register-forms.destroy', $f->id) }}" onsubmit="return confirm('Hapus form dari {{ $f->tenant->name }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="tombol tombol-merah tombol-kecil">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection