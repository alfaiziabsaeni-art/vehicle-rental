@extends('layouts.app')

@section('title', 'Kelola Pengguna')
@section('heading', 'Kelola Pengguna')
@section('subheading', 'Daftar akun penyewa, admin, dan petugas lapangan.')

@section('content')
    @include('tenant.partials.style')
    @include('admin.partials.style')

    <form method="GET" action="{{ route('admin.users.index') }}" class="filter-bar">
        <div>
            <label for="q">Cari</label>
            <input type="search" id="q" name="q" value="{{ request('q') }}" placeholder="Nama, email, atau no. HP">
        </div>
        <div>
            <label for="role">Role</label>
            <select id="role" name="role">
                <option value="">Semua role</option>
                @foreach ($roles as $kunci => $label)
                    <option value="{{ $kunci }}" @selected(request('role') == $kunci)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <button type="submit" class="tombol tombol-gelap">Terapkan</button>
        <a href="{{ route('admin.users.index') }}" class="tombol tombol-putih">Reset</a>
    </form>

    <div class="kotak">
        <table class="tabel">
            <thead>
                <tr><th>Nama</th><th>No. WhatsApp</th><th>Booking</th><th>Terdaftar</th><th>Role</th><th></th></tr>
            </thead>
            <tbody>
                @foreach ($users as $u)
                    <tr>
                        <td data-label="Nama"><b>{{ $u->name }}</b><div class="teks-abu">{{ $u->email }}</div></td>
                        <td data-label="No. WhatsApp">{{ $u->phone ?? '-' }}</td>
                        <td data-label="Booking">{{ $u->appointments_count }}</td>
                        <td data-label="Terdaftar">{{ $u->created_at->format('d/m/Y') }}</td>
                        <td data-label="Role">
                            @if ($u->id == request()->user()->id)
                                <span class="badge badge-biru">{{ $roles[$u->role] ?? $u->role }} (kamu)</span>
                            @else
                                <form method="POST" action="{{ route('admin.users.update', $u) }}" class="aksi-tabel">
                                    @csrf
                                    @method('PUT')
                                    <select name="role" onchange="this.form.submit()" style="padding: 6px 30px 6px 8px; border: 1px solid #cbd5e1; border-radius: 8px;">
                                        @foreach ($roles as $kunci => $label)
                                            <option value="{{ $kunci }}" @selected($u->role == $kunci)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </form>
                            @endif
                        </td>
                        <td data-label="">
                            @if ($u->id != request()->user()->id)
                                <form method="POST" action="{{ route('admin.users.destroy', $u) }}" onsubmit="return confirm('Hapus akun {{ $u->name }}?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="tombol tombol-merah tombol-kecil">Hapus</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection