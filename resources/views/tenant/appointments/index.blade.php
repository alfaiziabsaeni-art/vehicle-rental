@extends('layouts.app')

@section('title', 'Booking Saya')
@section('heading', 'Riwayat Sewa (Booking Saya)')
@section('subheading', 'Semua booking kamu, dari yang menunggu bayar sampai yang sudah selesai.')

@section('content')
    @include('tenant.partials.style')

    <style>
        .atas {
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 10px;
            margin-bottom: 14px;
            flex-wrap: wrap;
        }

        .tab-filter a {
            display: inline-block;
            padding: 7px 12px;
            border-radius: 20px;
            font-size: 13px;
            color: #475569;
            border: 1px solid #e2e8f0;
            background: white;
            text-decoration: none;
            margin: 0 4px 6px 0;
        }

        .tab-filter a.aktif {
            background: #0f172a;
            color: white;
            border-color: #0f172a;
        }
    </style>

    @php
        $filter = request('status');
        $grup = [
            ''         => 'Semua',
            'aktif'    => 'Aktif',
            'menunggu' => 'Menunggu Bayar',
            'selesai'  => 'Selesai',
            'batal'    => 'Dibatalkan',
        ];
        $cocok = function ($a) use ($filter) {
            if ($filter === 'aktif')    return in_array($a->status, ['confirmed', 'approved', 'in_use']);
            if ($filter === 'menunggu') return $a->status === 'pending_payment';
            if ($filter === 'selesai')  return $a->status === 'completed';
            if ($filter === 'batal')    return $a->status === 'cancelled';
            return true;
        };
        $list = $appointments->filter($cocok);
    @endphp

    <div class="atas">
        <div class="tab-filter">
            @foreach ($grup as $kunci => $label)
                <a href="{{ route('appointments.index', $kunci ? ['status' => $kunci] : []) }}" class="{{ $filter == $kunci ? 'aktif' : '' }}">{{ $label }}</a>
            @endforeach
        </div>
        <a href="{{ route('vehicles.index') }}" class="tombol tombol-hijau">+ Booking Baru</a>
    </div>

    @if ($list->isEmpty())
        <div class="kosong">Belum ada booking di kategori ini.</div>
    @else
        <div class="kotak">
            <table class="tabel">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Unit</th>
                        <th>Jadwal</th>
                        <th>Total</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($list as $a)
                        @php $bayar = $a->payments->sortByDesc('id')->first(); @endphp
                        <tr>
                            <td data-label="Kode"><b>{{ $a->booking_code }}</b></td>
                            <td data-label="Unit">{{ $a->vehicle->name }}</td>
                            <td data-label="Jadwal">{{ $a->pickup_at->format('d/m/Y H:i') }}<br><span class="teks-abu">s/d {{ $a->return_at->format('d/m/Y H:i') }}</span></td>
                            <td data-label="Total">Rp {{ number_format($a->total_price, 0, ',', '.') }}</td>
                            <td data-label="Status">
                                @include('tenant.partials.status-badge', ['status' => $a->status, 'label' => $a->statusLabel()])
                                @if ($a->status === 'pending_payment' && $bayar && $bayar->isPayable())
                                    <div class="teks-abu">Bayar sebelum {{ $bayar->expires_at->format('H:i') }}</div>
                                @elseif ($a->status === 'pending_payment' && $bayar && $bayar->status === 'pending')
                                    <div class="teks-abu">Menunggu admin</div>
                                @endif
                            </td>
                            <td data-label="">
                                @if ($a->status === 'pending_payment' && (! $bayar || $bayar->isPayable()))
                                    <a href="{{ route('payments.create', ['appointment_id' => $a->id]) }}" class="tombol tombol-hijau">Bayar</a>
                                @elseif ($a->hasPass())
                                    <a href="{{ route('passes.show', $a->id) }}" class="tombol tombol-hijau">QR Pass</a>
                                @elseif ($bayar)
                                    <a href="{{ route('payments.show', $bayar->id) }}" class="tombol tombol-putih">Detail</a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection