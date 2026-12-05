@extends('layouts.app')

@section('title', 'Form Registrasi')
@section('heading', 'Form Registrasi Saya')
@section('subheading', 'Form pendaftaran sewa yang sudah kamu kirim ke admin.')

@section('content')
    @include('tenant.partials.style')

    <div style="margin-bottom: 12px;">
        <a href="{{ route('register-forms.create') }}" class="tombol tombol-hijau">+ Isi Form Baru</a>
    </div>

    @if ($registerForms->isEmpty())
        <div class="kosong">Kamu belum pernah mengisi form registrasi.</div>
    @else
        <div class="kotak">
            <table class="tabel">
                <thead>
                    <tr><th>Dikirim</th><th>Kendaraan</th><th>No. HP</th><th>Tanggal appointment</th></tr>
                </thead>
                <tbody>
                    @foreach ($registerForms as $f)
                        <tr>
                            <td data-label="Dikirim">{{ $f->created_at->format('d/m/Y H:i') }}</td>
                            <td data-label="Kendaraan"><b>{{ $f->vehicle->name }}</b></td>
                            <td data-label="No. HP">{{ $f->phone_number }}</td>
                            <td data-label="Tanggal appointment">{{ $f->appointment_date->format('d/m/Y') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection