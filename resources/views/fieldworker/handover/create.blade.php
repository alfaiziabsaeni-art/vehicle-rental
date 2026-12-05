@extends('layouts.app')

@section('title', 'Checklist Serah-Terima')
@section('heading', $type == 'pickup' ? 'Checklist Pengambilan Unit' : 'Checklist Pengembalian Unit')
@section('subheading', $appointment->booking_code . ' · ' . $appointment->vehicle->name . ' (' . $appointment->vehicle->plate_number . ')')

@section('content')
    @include('tenant.partials.style')
    @include('admin.partials.style')

    <style>
        .pilihan-radio label {
            display: inline-block;
            margin-right: 14px;
            font-weight: normal;
        }

        .pilihan-radio input,
        .centang input {
            appearance: auto;
            -webkit-appearance: auto;
            width: 16px;
            height: 16px;
            padding: 0;
            margin-right: 4px;
            vertical-align: middle;
        }

        .baris-info {
            gap: 12px;
        }

        .centang {
            display: flex;
            gap: 8px;
            align-items: flex-start;
            margin-top: 12px;
        }

        .centang input {
            margin-top: 3px;
            flex-shrink: 0;
        }
    </style>

    <div class="kotak">
        <div class="baris-info"><span>Penyewa</span><b>{{ $appointment->tenant->name }} ({{ $appointment->tenant->phone ?? '-' }})</b></div>
        <div class="baris-info"><span>Jadwal</span><b>{{ $appointment->pickup_at->format('d/m/Y H:i') }} s/d {{ $appointment->return_at->format('d/m/Y H:i') }}</b></div>
        <div class="baris-info"><span>Status</span>@include('tenant.partials.status-badge', ['status' => $appointment->status, 'label' => $appointment->statusLabel()])</div>
    </div>

    @if ($type == 'return' && $pickup)
        <div class="kotak">
            <b>Kondisi saat diambil ({{ $pickup->checked_at->format('d/m/Y H:i') }})</b>
            <div class="baris-info"><span>Bensin</span><b>{{ \App\Models\HandoverChecklist::FUEL[$pickup->fuel_level] ?? $pickup->fuel_level }}</b></div>
            <div class="baris-info"><span>Spion</span><b>{{ $pickup->mirrors_ok ? 'Baik' : 'Bermasalah' }}</b></div>
            <div class="baris-info"><span>Body</span><b>{{ $pickup->body_ok ? 'Baik' : 'Ada kerusakan' }}</b></div>
            @if ($pickup->notes)
                <div class="baris-info"><span>Catatan</span><b>{{ $pickup->notes }}</b></div>
            @endif
        </div>
    @endif

    {{-- ===== KAN-61: checklist serah-terima ===== --}}
    <form method="POST" action="{{ route('fieldworker.handover.store', $appointment->id) }}" enctype="multipart/form-data" class="kotak">
        @csrf

        <div class="isian-grid">
            <div class="isian">
                <label for="fuel_level">Level bensin</label>
                <select id="fuel_level" name="fuel_level" required>
                    @foreach (\App\Models\HandoverChecklist::FUEL as $kunci => $label)
                        <option value="{{ $kunci }}" @selected(old('fuel_level', 'full') == $kunci)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('fuel_level') <div class="salah">{{ $message }}</div> @enderror
            </div>

            <div class="isian">
                <label for="evidence_photo">Foto bukti (opsional)</label>
                <input type="file" id="evidence_photo" name="evidence_photo" accept="image/*" capture="environment">
                @error('evidence_photo') <div class="salah">{{ $message }}</div> @enderror
            </div>

            <div class="isian pilihan-radio">
                <label style="display: block; font-weight: bold;">Kondisi spion</label>
                <label><input type="radio" name="mirrors_ok" value="1" @checked(old('mirrors_ok', '1') == '1')> Baik</label>
                <label><input type="radio" name="mirrors_ok" value="0" @checked(old('mirrors_ok') == '0')> Bermasalah</label>
            </div>

            <div class="isian pilihan-radio">
                <label style="display: block; font-weight: bold;">Kondisi body</label>
                <label><input type="radio" name="body_ok" value="1" @checked(old('body_ok', '1') == '1')> Baik</label>
                <label><input type="radio" name="body_ok" value="0" @checked(old('body_ok') == '0')> Ada kerusakan</label>
            </div>

            <div class="isian isian-penuh">
                <label for="notes">Catatan</label>
                <textarea id="notes" name="notes" rows="3" placeholder="Contoh: baret kecil di pintu kiri">{{ old('notes') }}</textarea>
                @error('notes') <div class="salah">{{ $message }}</div> @enderror
            </div>
        </div>

        <label class="centang">
            <input type="checkbox" name="confirm" value="1" @checked(old('confirm'))>
            <span>Saya sudah mengecek unit bersama penyewa dan data di atas sesuai kondisi sebenarnya.</span>
        </label>
        @error('confirm') <div class="salah" style="color: #b91c1c;">{{ $message }}</div> @enderror

        <div class="aksi-form">
            <button type="submit" class="tombol tombol-hijau">{{ $type == 'pickup' ? 'Serahkan Unit' : 'Terima Unit Kembali' }}</button>
            <a href="{{ route('fieldworker.appointments.index') }}" class="tombol tombol-putih">Batal</a>
        </div>
    </form>
@endsection