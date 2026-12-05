@extends('layouts.app')

@section('title', 'Riwayat Serah-Terima')
@section('heading', 'Riwayat Serah-Terima')
@section('subheading', 'Catatan checklist pengambilan dan pengembalian unit.')

@section('content')
    @include('tenant.partials.style')
    @include('admin.partials.style')

    {{-- ===== KAN-62: riwayat ===== --}}
    <form method="GET" action="{{ route('fieldworker.history') }}" class="filter-bar">
        <div>
            <label for="type">Jenis</label>
            <select id="type" name="type">
                <option value="">Semua jenis</option>
                @foreach (\App\Models\HandoverChecklist::TYPE as $kunci => $label)
                    <option value="{{ $kunci }}" @selected(request('type') == $kunci)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="milik">Petugas</label>
            <select id="milik" name="milik">
                <option value="">Punya saya</option>
                <option value="semua" @selected(request('milik') == 'semua')>Semua petugas</option>
            </select>
        </div>
        <button type="submit" class="tombol tombol-gelap">Terapkan</button>
    </form>

    @if ($checklists->isEmpty())
        <div class="kosong">Belum ada riwayat serah-terima.</div>
    @else
        <div class="kotak">
            <table class="tabel">
                <thead>
                    <tr><th>Waktu</th><th>Jenis</th><th>Booking</th><th>Bensin</th><th>Kondisi</th><th>Petugas</th><th>Foto</th></tr>
                </thead>
                <tbody>
                    @foreach ($checklists as $c)
                        <tr>
                            <td data-label="Waktu">{{ $c->checked_at->format('d/m/Y H:i') }}</td>
                            <td data-label="Jenis"><span class="badge {{ $c->handover_type == 'pickup' ? 'badge-biru' : 'badge-hijau' }}">{{ \App\Models\HandoverChecklist::TYPE[$c->handover_type] ?? $c->handover_type }}</span></td>
                            <td data-label="Booking"><b>{{ $c->appointment->booking_code }}</b><div class="teks-abu">{{ $c->appointment->vehicle->name }} · {{ $c->appointment->tenant->name }}</div></td>
                            <td data-label="Bensin">{{ \App\Models\HandoverChecklist::FUEL[$c->fuel_level] ?? $c->fuel_level }}</td>
                            <td data-label="Kondisi">
                                Spion {{ $c->mirrors_ok ? 'baik' : 'bermasalah' }}, body {{ $c->body_ok ? 'baik' : 'rusak' }}
                                @if ($c->notes)<div class="teks-abu">{{ $c->notes }}</div>@endif
                            </td>
                            <td data-label="Petugas">{{ $c->fieldWorker->name }}</td>
                            <td data-label="Foto">
                                @if ($c->evidence_photo_url)
                                    <a href="{{ $c->evidence_photo_url }}" target="_blank">Lihat</a>
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
@endsection