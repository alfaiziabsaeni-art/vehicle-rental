@extends('layouts.app')

@section('title', 'QR Pass')
@section('heading', 'QR Pass Saya')
@section('subheading', 'Tiket digital untuk serah-terima kendaraan. Terbit setelah pembayaran lunas.')

@section('content')
    @include('tenant.partials.style')

    <style>
        .daftar-pass {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
            gap: 14px;
        }

        .mini-pass {
            background: white;
            border: 1px solid #e2e8f0;
            border-left: 6px solid #10b981;
            border-radius: 12px;
            padding: 16px;
        }

        .mini-pass .kode {
            font-weight: bold;
            font-size: 16px;
            color: #0f172a;
            margin: 6px 0 2px;
        }

        .mini-pass .tombol {
            margin-top: 12px;
            width: 100%;
        }
    </style>

    @if ($appointments->isEmpty())
        <div class="kosong">
            Belum ada QR Pass. QR Pass muncul di sini setelah pembayaran booking lunas.<br><br>
            <a href="{{ route('appointments.index') }}" class="tombol tombol-putih">Lihat Booking Saya</a>
        </div>
    @else
        <div class="daftar-pass">
            @foreach ($appointments as $a)
                <div class="mini-pass">
                    @include('tenant.partials.status-badge', ['status' => $a->status, 'label' => $a->statusLabel()])
                    <div class="kode">{{ $a->booking_code }}</div>
                    <div>{{ $a->vehicle->name }}</div>
                    <div class="teks-abu">{{ $a->pickup_at->format('d/m/Y H:i') }} – {{ $a->return_at->format('d/m/Y H:i') }}</div>
                    <a href="{{ route('passes.show', $a->id) }}" class="tombol tombol-hijau">Buka QR Pass</a>
                </div>
            @endforeach
        </div>
    @endif
@endsection