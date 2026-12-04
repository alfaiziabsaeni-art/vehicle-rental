@extends('layouts.app')

@section('title', 'Status Pembayaran')
@section('heading', 'Status Pembayaran')
@section('subheading', 'Booking ' . $payment->appointment->booking_code)

@section('content')
    @include('tenant.partials.style')

    <style>
        .status-besar {
            text-align: center;
            padding: 28px 20px;
        }

        .status-besar .ikon {
            font-size: 44px;
        }

        .status-besar h2 {
            font-size: 22px;
            margin: 8px 0 4px;
        }

        /* Langkah-langkah status */
        .langkah {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .langkah li {
            position: relative;
            padding: 0 0 18px 30px;
            color: #94a3b8;
        }

        .langkah li::before {
            content: "";
            position: absolute;
            left: 4px;
            top: 4px;
            width: 12px;
            height: 12px;
            border-radius: 50%;
            background: #e2e8f0;
        }

        .langkah li.selesai { color: #0f172a; }
        .langkah li.selesai::before { background: #10b981; }
        .langkah li.gagal { color: #991b1b; }
        .langkah li.gagal::before { background: #dc2626; }

        .aksi {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            justify-content: center;
            margin-top: 16px;
        }
    </style>

    @php
        $a = $payment->appointment;
        $lunas = $payment->status === 'paid';
        $gagal = in_array($payment->status, ['expired', 'rejected', 'failed']) || $a->status === 'cancelled';
        $menungguAdmin = $payment->gateway === 'manual' && $payment->status === 'pending';
    @endphp

    <div class="kotak status-besar">
        @if ($lunas)
            <div class="ikon">✅</div>
            <h2>Pembayaran Lunas</h2>
            <p class="teks-abu">Dibayar {{ optional($payment->paid_at)->format('d/m/Y H:i') }}. QR Pass sudah terbit.</p>
            <div class="aksi">
                <a href="{{ route('passes.show', $a->id) }}" class="tombol tombol-hijau">Lihat QR Pass</a>
            </div>
        @elseif ($gagal)
            <div class="ikon">❌</div>
            <h2>{{ $payment->status === 'rejected' ? 'Pembayaran Ditolak' : 'Booking Dibatalkan' }}</h2>
            <p class="teks-abu">
                @if ($payment->status === 'rejected')
                    Admin menolak bukti pembayaran. Silakan hubungi admin atau booking ulang.
                @else
                    Batas waktu pembayaran habis, jadi booking dibatalkan otomatis dan unit kembali tersedia.
                @endif
            </p>
            <div class="aksi">
                <a href="{{ route('appointments.create', ['vehicle_id' => $a->vehicle_id]) }}" class="tombol tombol-gelap">Booking Ulang</a>
            </div>
        @elseif ($menungguAdmin)
            <div class="ikon">⏳</div>
            <h2>Menunggu Konfirmasi Admin</h2>
            <p class="teks-abu">Konfirmasi transfer sudah dikirim. QR Pass terbit setelah admin menyetujui.</p>
        @else
            <div class="ikon">🕒</div>
            <h2>Belum Dibayar</h2>
            <p class="teks-abu">Bayar sebelum {{ $payment->expires_at->format('d/m/Y H:i') }} supaya booking tidak batal.</p>
            <div class="aksi">
                <a href="{{ route('payments.create', ['appointment_id' => $a->id]) }}" class="tombol tombol-hijau">Lanjutkan Pembayaran</a>
                @if ($payment->gateway === 'midtrans')
                    <form method="POST" action="{{ route('payments.check', $payment->id) }}">
                        @csrf
                        <button type="submit" class="tombol tombol-putih">Cek Status</button>
                    </form>
                @endif
            </div>
        @endif
    </div>

    <div class="kotak">
        <h2>Perjalanan pembayaran</h2>
        <ul class="langkah">
            <li class="selesai">Booking dibuat — {{ $a->created_at->format('d/m/Y H:i') }}</li>
            <li class="selesai">Tagihan terbit, batas bayar {{ $payment->expires_at->format('d/m/Y H:i') }}</li>
            @if ($gagal)
                <li class="gagal">{{ $payment->status === 'rejected' ? 'Pembayaran ditolak admin' : 'Dibatalkan otomatis (waktu habis)' }}</li>
            @else
                <li class="{{ $menungguAdmin || $lunas ? 'selesai' : '' }}">Pembayaran dikirim</li>
                <li class="{{ $lunas ? 'selesai' : '' }}">Pembayaran diverifikasi</li>
                <li class="{{ $a->hasPass() ? 'selesai' : '' }}">QR Pass terbit & dikirim ke WhatsApp</li>
            @endif
        </ul>
    </div>

    <div class="kotak">
        <h2>Detail</h2>
        <div class="baris-info"><span>Status</span><span>@include('tenant.partials.status-badge', ['status' => $payment->status, 'label' => $payment->statusLabel()])</span></div>
        <div class="baris-info"><span>No. tagihan</span><span>{{ $payment->gateway_order_id }}</span></div>
        <div class="baris-info"><span>Metode</span><span>{{ $payment->gateway === 'midtrans' ? 'Midtrans' : 'Transfer manual' }}</span></div>
        <div class="baris-info"><span>Unit</span><span>{{ $a->vehicle->name }}</span></div>
        <div class="baris-info"><span>Jadwal</span><span>{{ $a->pickup_at->format('d/m/Y H:i') }} – {{ $a->return_at->format('d/m/Y H:i') }}</span></div>
        <div class="baris-info"><span>Jumlah</span><span>Rp {{ number_format($payment->amount, 0, ',', '.') }}</span></div>
    </div>

    <a href="{{ route('payments.index') }}" class="tombol tombol-putih">← Semua pembayaran</a>
@endsection