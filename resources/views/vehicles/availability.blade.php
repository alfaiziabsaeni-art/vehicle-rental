@extends('layouts.app')

@section('title', 'Cek Ketersediaan')
@section('heading', 'Cek Ketersediaan Kendaraan')
@section('subheading', 'Pilih rentang waktu untuk melihat unit yang masih bisa disewa.')

@section('content')
    @include('tenant.partials.style')
    @include('admin.partials.style')

    {{-- ===== KAN-58: cek ketersediaan (admin & petugas lapangan) ===== --}}
    <form method="GET" action="{{ route('vehicles.availability') }}" class="filter-bar">
        <div>
            <label for="pickup_at">Mulai</label>
            <input type="datetime-local" id="pickup_at" name="pickup_at" value="{{ request('pickup_at') }}">
        </div>
        <div>
            <label for="return_at">Sampai</label>
            <input type="datetime-local" id="return_at" name="return_at" value="{{ request('return_at') }}">
        </div>
        <button type="submit" class="tombol tombol-gelap">Cek</button>
        <a href="{{ route('vehicles.availability') }}" class="tombol tombol-putih">Reset</a>
    </form>

    @if (request('pickup_at') && request('return_at'))
        <p class="teks-abu">Ketersediaan untuk {{ \Carbon\Carbon::parse(request('pickup_at'))->format('d/m/Y H:i') }} s/d {{ \Carbon\Carbon::parse(request('return_at'))->format('d/m/Y H:i') }}:
            <b>{{ $vehicles->where('is_available', true)->count() }} dari {{ $vehicles->count() }} unit tersedia</b></p>
    @else
        <p class="teks-abu">Belum pilih waktu, jadi yang ditampilkan status unit saat ini.</p>
    @endif

    <div class="kotak">
        <table class="tabel">
            <thead>
                <tr><th>Kendaraan</th><th>Plat</th><th>Tipe</th><th>Harga / hari</th><th>Ketersediaan</th></tr>
            </thead>
            <tbody>
                @foreach ($vehicles as $v)
                    <tr>
                        <td data-label="Kendaraan"><b>{{ $v->name }}</b></td>
                        <td data-label="Plat">{{ $v->plate_number }}</td>
                        <td data-label="Tipe">{{ $v->type }}</td>
                        <td data-label="Harga / hari">Rp {{ number_format($v->price_per_day, 0, ',', '.') }}</td>
                        <td data-label="Ketersediaan">
                            @if ($v->is_available)
                                <span class="badge badge-hijau">Tersedia</span>
                            @elseif ($v->status != 'available')
                                <span class="badge">Sedang disewa</span>
                            @else
                                <span class="badge badge-merah">Bentrok jadwal</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection