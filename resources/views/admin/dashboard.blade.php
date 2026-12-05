@extends('layouts.app')

@section('title', 'Dashboard Admin')
@section('heading', 'Dashboard Admin')
@section('subheading', 'Ringkasan kendaraan, jadwal, dan pembayaran hari ini.')

@section('content')
    @include('tenant.partials.style')
    @include('admin.partials.style')

    {{-- ===== KAN-54: angka ringkasan ===== --}}
    <div class="stat-grid">
        <div class="stat stat-biru">
            <small>Total kendaraan</small>
            <b>{{ $stats['kendaraan'] }}</b>
            <div class="teks-abu">{{ $stats['tersedia'] }} tersedia · {{ $stats['disewa'] }} disewa</div>
        </div>
        <div class="stat stat-hijau">
            <small>Jadwal ambil hari ini</small>
            <b>{{ $stats['jadwal_hari_ini'] }}</b>
            <div class="teks-abu">booking terkonfirmasi</div>
        </div>
        <div class="stat stat-kuning">
            <small>Pembayaran perlu dicek</small>
            <b>{{ $stats['perlu_dicek'] }}</b>
            <div class="teks-abu"><a href="{{ route('admin.payments.index') }}">Buka transaksi →</a></div>
        </div>
        <div class="stat">
            <small>Pendapatan bulan ini</small>
            <b>Rp {{ number_format($stats['pendapatan'], 0, ',', '.') }}</b>
            <div class="teks-abu">dari pembayaran lunas</div>
        </div>
    </div>

    <div class="kotak">
        <h2>Pembayaran menunggu persetujuan</h2>
        @if ($pembayaranPending->isEmpty())
            <p class="teks-abu">Tidak ada pembayaran yang perlu dicek.</p>
        @else
            <table class="tabel">
                <thead>
                    <tr><th>No. Tagihan</th><th>Penyewa</th><th>Unit</th><th>Jumlah</th><th></th></tr>
                </thead>
                <tbody>
                    @foreach ($pembayaranPending as $p)
                        <tr>
                            <td data-label="No. Tagihan">{{ $p->gateway_order_id }}</td>
                            <td data-label="Penyewa">{{ $p->appointment->tenant->name }}</td>
                            <td data-label="Unit">{{ $p->appointment->vehicle->name }}</td>
                            <td data-label="Jumlah">Rp {{ number_format($p->amount, 0, ',', '.') }}</td>
                            <td data-label=""><a href="{{ route('admin.payments.index') }}" class="tombol tombol-hijau tombol-kecil">Cek</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="kotak">
        <h2>Booking terbaru</h2>
        @if ($bookingTerbaru->isEmpty())
            <p class="teks-abu">Belum ada booking.</p>
        @else
            <table class="tabel">
                <thead>
                    <tr><th>Kode</th><th>Penyewa</th><th>Unit</th><th>Jadwal ambil</th><th>Status</th></tr>
                </thead>
                <tbody>
                    @foreach ($bookingTerbaru as $a)
                        <tr>
                            <td data-label="Kode"><b>{{ $a->booking_code }}</b></td>
                            <td data-label="Penyewa">{{ $a->tenant->name }}</td>
                            <td data-label="Unit">{{ $a->vehicle->name }}</td>
                            <td data-label="Jadwal ambil">{{ $a->pickup_at->format('d/m/Y H:i') }}</td>
                            <td data-label="Status">@include('tenant.partials.status-badge', ['status' => $a->status, 'label' => $a->statusLabel()])</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            <p><a href="{{ route('admin.appointments.index') }}">Lihat semua appointment →</a></p>
        @endif
    </div>
@endsection