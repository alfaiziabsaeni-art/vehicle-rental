@extends('layouts.app')

@section('title', 'Jadwal Serah-Terima')
@section('heading', 'Jadwal Serah-Terima')
@section('subheading', 'Unit yang harus diserahkan dan diterima kembali.')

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

        .kartu-jadwal {
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 14px;
            margin-bottom: 10px;
        }

        .kartu-jadwal .atas {
            display: flex;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 6px;
        }

        .kartu-jadwal .tombol {
            width: 100%;
            text-align: center;
            margin-top: 10px;
        }

        .judul-bagian {
            font-size: 15px;
            margin: 18px 0 8px;
        }

        .terlambat {
            color: #b91c1c;
            font-weight: bold;
        }
    </style>

    {{-- ===== KAN-59: jadwal hari ini / semua ===== --}}
    <div class="tab-filter">
        <a href="{{ route('fieldworker.appointments.index') }}" class="{{ $hariIni ? 'aktif' : '' }}">Hari ini</a>
        <a href="{{ route('fieldworker.appointments.index', ['tampil' => 'semua']) }}" class="{{ $hariIni ? '' : 'aktif' }}">Semua</a>
        <a href="{{ route('fieldworker.scan') }}" class="tombol tombol-hijau tombol-kecil" style="float: right;">Scan QR Pass</a>
    </div>

    <h3 class="judul-bagian">Pengambilan unit ({{ $ambil->count() }})</h3>
    @forelse ($ambil as $a)
        <div class="kartu-jadwal">
            <div class="atas">
                <b>{{ $a->vehicle->name }}</b>
                @include('tenant.partials.status-badge', ['status' => $a->status, 'label' => $a->statusLabel()])
            </div>
            <div class="teks-abu">{{ $a->booking_code }} · {{ $a->vehicle->plate_number }}</div>
            <div>Penyewa: {{ $a->tenant->name }} ({{ $a->tenant->phone ?? '-' }})</div>
            <div class="{{ $a->pickup_at->isPast() ? 'terlambat' : '' }}">Ambil: {{ $a->pickup_at->format('d/m/Y H:i') }}</div>
            <a href="{{ route('fieldworker.handover.create', $a->id) }}" class="tombol tombol-gelap">Proses Pengambilan</a>
        </div>
    @empty
        <div class="kosong">Tidak ada unit yang perlu diserahkan.</div>
    @endforelse

    <h3 class="judul-bagian">Pengembalian unit ({{ $kembali->count() }})</h3>
    @forelse ($kembali as $a)
        <div class="kartu-jadwal">
            <div class="atas">
                <b>{{ $a->vehicle->name }}</b>
                @include('tenant.partials.status-badge', ['status' => $a->status, 'label' => $a->statusLabel()])
            </div>
            <div class="teks-abu">{{ $a->booking_code }} · {{ $a->vehicle->plate_number }}</div>
            <div>Penyewa: {{ $a->tenant->name }} ({{ $a->tenant->phone ?? '-' }})</div>
            <div class="{{ $a->return_at->isPast() ? 'terlambat' : '' }}">Kembali: {{ $a->return_at->format('d/m/Y H:i') }}</div>
            <a href="{{ route('fieldworker.handover.create', $a->id) }}" class="tombol tombol-gelap">Proses Pengembalian</a>
        </div>
    @empty
        <div class="kosong">Tidak ada unit yang perlu diterima kembali.</div>
    @endforelse
@endsection