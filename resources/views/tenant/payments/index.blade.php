@extends('layouts.app')

@section('title', 'Pembayaran')
@section('heading', 'Pembayaran Saya')
@section('subheading', 'Semua tagihan sewa beserta statusnya.')

@section('content')
    @include('tenant.partials.style')

    @if ($payments->isEmpty())
        <div class="kosong">
            Belum ada pembayaran.<br><br>
            <a href="{{ route('vehicles.index') }}" class="tombol tombol-hijau">Cari Kendaraan</a>
        </div>
    @else
        <div class="kotak">
            <table class="tabel">
                <thead>
                    <tr>
                        <th>No. Tagihan</th>
                        <th>Booking</th>
                        <th>Unit</th>
                        <th>Jumlah</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($payments as $payment)
                        <tr>
                            <td data-label="No. Tagihan">{{ $payment->gateway_order_id }}</td>
                            <td data-label="Booking">{{ $payment->appointment->booking_code }}</td>
                            <td data-label="Unit">{{ $payment->appointment->vehicle->name }}</td>
                            <td data-label="Jumlah">Rp {{ number_format($payment->amount, 0, ',', '.') }}</td>
                            <td data-label="Status">
                                @include('tenant.partials.status-badge', ['status' => $payment->status, 'label' => $payment->statusLabel()])
                                @if ($payment->isPayable())
                                    <div class="teks-abu">Batas: {{ $payment->expires_at->format('d/m H:i') }}</div>
                                @endif
                            </td>
                            <td data-label="">
                                @if ($payment->isPayable())
                                    <a href="{{ route('payments.create', ['appointment_id' => $payment->appointment_id]) }}" class="tombol tombol-hijau">Bayar</a>
                                @elseif ($payment->status === 'paid')
                                    <a href="{{ route('passes.show', $payment->appointment_id) }}" class="tombol tombol-hijau">QR Pass</a>
                                @else
                                    <a href="{{ route('payments.show', $payment->id) }}" class="tombol tombol-putih">Detail</a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection