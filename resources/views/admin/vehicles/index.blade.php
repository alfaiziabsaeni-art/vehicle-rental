@extends('layouts.app')

@section('title', 'Kelola Kendaraan')
@section('heading', 'Kelola Kendaraan')
@section('subheading', 'Tambah, ubah, dan hapus data kendaraan yang disewakan.')

@section('content')
    @include('tenant.partials.style')
    @include('admin.partials.style')

    <div class="atas-halaman">
        <span class="teks-abu">{{ $vehicles->count() }} kendaraan terdaftar</span>
        <a href="{{ route('admin.vehicles.create') }}" class="tombol tombol-hijau">+ Tambah Kendaraan</a>
    </div>

    @if ($vehicles->isEmpty())
        <div class="kosong">Belum ada kendaraan. Klik "Tambah Kendaraan" untuk menambahkan.</div>
    @else
        <div class="kotak">
            <table class="tabel">
                <thead>
                    <tr><th>Nama</th><th>Plat</th><th>Tipe</th><th>Transmisi</th><th>Harga / hari</th><th>Status</th><th></th></tr>
                </thead>
                <tbody>
                    @foreach ($vehicles as $v)
                        <tr>
                            <td data-label="Nama"><b>{{ $v->name }}</b><div class="teks-abu">{{ $v->brand }} · {{ $v->seats }} kursi</div></td>
                            <td data-label="Plat">{{ $v->plate_number }}</td>
                            <td data-label="Tipe">{{ $v->type }}</td>
                            <td data-label="Transmisi">{{ $v->transmission == 'automatic' ? 'Otomatis' : 'Manual' }}</td>
                            <td data-label="Harga / hari">Rp {{ number_format($v->price_per_day, 0, ',', '.') }}</td>
                            <td data-label="Status">
                                <span class="badge {{ $v->status == 'available' ? 'badge-hijau' : '' }}">{{ $v->status == 'available' ? 'Tersedia' : 'Disewa' }}</span>
                            </td>
                            <td data-label="">
                                <div class="aksi-tabel">
                                    <a href="{{ route('admin.vehicles.edit', $v) }}" class="tombol tombol-putih tombol-kecil">Ubah</a>
                                    <form method="POST" action="{{ route('admin.vehicles.destroy', $v) }}" onsubmit="return confirm('Hapus {{ $v->name }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="tombol tombol-merah tombol-kecil">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection