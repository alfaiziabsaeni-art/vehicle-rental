@extends('layouts.app')

@section('title', 'Kelola Appointment')
@section('heading', 'Kelola Appointment')
@section('subheading', 'Semua booking penyewa beserta status pembayarannya.')

@section('content')
    @include('tenant.partials.style')
    @include('admin.partials.style')

    {{-- ===== KAN-55: filter ===== --}}
    <form method="GET" action="{{ route('admin.appointments.index') }}" class="filter-bar">
        <div>
            <label for="q">Cari</label>
            <input type="search" id="q" name="q" value="{{ request('q') }}" placeholder="Kode, penyewa, unit">
        </div>
        <div>
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="">Semua status</option>
                @foreach ($statuses as $kunci => $label)
                    @if ($kunci != 'approved')
                        <option value="{{ $kunci }}" @selected(request('status') == $kunci)>{{ $label }}</option>
                    @endif
                @endforeach
            </select>
        </div>
        <div>
            <label for="date">Tanggal ambil</label>
            <input type="date" id="date" name="date" value="{{ request('date') }}">
        </div>
        <button type="submit" class="tombol tombol-gelap">Terapkan</button>
        <a href="{{ route('admin.appointments.index') }}" class="tombol tombol-putih">Reset</a>
    </form>

    @if ($appointments->isEmpty())
        <div class="kosong">Tidak ada appointment yang cocok.</div>
    @else
        <div class="kotak">
            <table class="tabel">
                <thead>
                    <tr><th>Kode</th><th>Penyewa</th><th>Unit</th><th>Jadwal</th><th>Total</th><th>Status</th><th></th></tr>
                </thead>
                <tbody>
                    @foreach ($appointments as $a)
                        @php $bayar = $a->payments->sortByDesc('id')->first(); @endphp
                        <tr>
                            <td data-label="Kode"><b>{{ $a->booking_code }}</b></td>
                            <td data-label="Penyewa">{{ $a->tenant->name }}<div class="teks-abu">{{ $a->tenant->phone }}</div></td>
                            <td data-label="Unit">{{ $a->vehicle->name }}</td>
                            <td data-label="Jadwal">{{ $a->pickup_at->format('d/m/Y H:i') }}<br><span class="teks-abu">s/d {{ $a->return_at->format('d/m/Y H:i') }}</span></td>
                            <td data-label="Total">Rp {{ number_format($a->total_price, 0, ',', '.') }}</td>
                            <td data-label="Status">
                                @include('tenant.partials.status-badge', ['status' => $a->status, 'label' => $a->statusLabel()])
                                @if ($bayar)
                                    <div class="teks-abu">Bayar: {{ $bayar->statusLabel() }}</div>
                                @endif
                            </td>
                            <td data-label="">
                                @if (in_array($a->status, ['pending_payment', 'confirmed', 'approved']))
                                    <form method="POST" action="{{ route('admin.appointments.cancel', $a->id) }}" onsubmit="return confirm('Batalkan booking {{ $a->booking_code }}?')">
                                        @csrf
                                        @method('PUT')
                                        <button type="submit" class="tombol tombol-merah tombol-kecil">Batalkan</button>
                                    </form>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection