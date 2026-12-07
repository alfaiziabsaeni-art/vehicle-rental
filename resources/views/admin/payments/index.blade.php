@extends('layouts.app')

@section('title', 'Transaksi')
@section('heading', 'Transaksi Pembayaran')
@section('subheading', 'Cek bukti transfer penyewa lalu setujui atau tolak.')

@section('content')
    @include('tenant.partials.style')
    @include('admin.partials.style')

    <style>
        .tab-filter a {
            display: inline-block;
            padding: 7px 12px;
            border-radius: 20px;
            font-size: 13px;
            color: #475569;
            border: 1px solid #e2e8f0;
            background: white;
            text-decoration: none;
            margin: 0 4px 12px 0;
        }

        .tab-filter a.aktif {
            background: #0f172a;
            color: white;
            border-color: #0f172a;
        }
    </style>

    <div class="tab-filter">
        <a href="{{ route('admin.payments.index', ['status' => 'perlu-dicek']) }}" class="{{ $filter == 'perlu-dicek' ? 'aktif' : '' }}">Perlu Dicek ({{ $jumlahPerluDicek }})</a>
        <a href="{{ route('admin.payments.index', ['status' => 'lunas']) }}" class="{{ $filter == 'lunas' ? 'aktif' : '' }}">Lunas</a>
        <a href="{{ route('admin.payments.index', ['status' => 'semua']) }}" class="{{ $filter == 'semua' ? 'aktif' : '' }}">Semua</a>
    </div>

    @if ($payments->isEmpty())
        <div class="kosong">{{ $filter == 'perlu-dicek' ? 'Tidak ada pembayaran yang menunggu persetujuan.' : 'Belum ada transaksi.' }}</div>
    @else
        <div class="kotak">
            <table class="tabel">
                <thead>
                    <tr><th>No. Tagihan</th><th>Penyewa</th><th>Booking</th><th>Jumlah</th><th>Metode</th><th>Status</th><th></th></tr>
                </thead>
                <tbody>
                    @foreach ($payments as $p)
                        <tr>
                            <td data-label="No. Tagihan">{{ $p->gateway_order_id }}<div class="teks-abu">{{ $p->created_at->format('d/m/Y H:i') }}</div></td>
                            <td data-label="Penyewa">{{ $p->appointment->tenant->name }}</td>
                            <td data-label="Booking">{{ $p->appointment->booking_code }}<div class="teks-abu">{{ $p->appointment->vehicle->name }}</div></td>
                            <td data-label="Jumlah"><b>Rp {{ number_format($p->amount, 0, ',', '.') }}</b></td>
                            <td data-label="Metode">{{ $p->gateway == 'midtrans' ? 'Midtrans' : 'Transfer manual' }}</td>
                            <td data-label="Status">@include('tenant.partials.status-badge', ['status' => $p->status, 'label' => $p->statusLabel()])</td>
                            <td data-label="">
                                @if ($p->status == 'pending' && $p->gateway == 'manual')
                                    <div class="aksi-tabel">
                                        <form method="POST" action="{{ route('admin.payments.approve', $p->id) }}" onsubmit="return confirm('Setujui pembayaran {{ $p->gateway_order_id }}?')">
                                            @csrf
                                            @method('PUT')
                                            <button type="submit" class="tombol tombol-hijau tombol-kecil">Setujui</button>
                                        </form>
                                        <form method="POST" action="{{ route('admin.payments.reject', $p->id) }}" onsubmit="return confirm('Tolak pembayaran {{ $p->gateway_order_id }}?')">
                                            @csrf
                                            @method('PUT')
                                            <button type="submit" class="tombol tombol-merah tombol-kecil">Tolak</button>
                                        </form>
                                    </div>
                                @elseif ($p->status == 'pending')
                                    <span class="teks-abu">Menunggu Midtrans</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection