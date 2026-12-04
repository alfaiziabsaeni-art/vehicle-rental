@extends('layouts.app')

@section('title', 'Booking Kendaraan')
@section('heading', 'Booking Kendaraan')
@section('subheading', 'Pilih unit, tanggal, lama sewa, lalu pilih jam serah-terima yang masih kosong.')

@section('content')
    @include('tenant.partials.style')

    <style>
        .booking {
            display: grid;
            grid-template-columns: 1fr;
            gap: 16px;
        }

        @media (min-width: 900px) {
            .booking { grid-template-columns: 2fr 1fr; }
        }

        .form-baris {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 12px;
            margin-bottom: 16px;
        }

        .form-baris label {
            display: block;
            font-size: 13px;
            color: #64748b;
            margin-bottom: 4px;
        }

        .form-baris input,
        .form-baris select {
            width: 100%;
            padding: 10px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 15px;
            background: white;
        }

        /* ===== Smart Slot Picker ===== */
        .slot-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(92px, 1fr));
            gap: 8px;
        }

        .slot {
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            padding: 10px 6px;
            text-align: center;
            background: white;
            cursor: pointer;
            font-size: 15px;
            font-weight: bold;
            color: #0f172a;
        }

        .slot small {
            display: block;
            font-size: 11px;
            font-weight: normal;
            color: #64748b;
        }

        .slot:hover { border-color: #10b981; }

        .slot.dipilih {
            background: #10b981;
            border-color: #10b981;
            color: white;
        }

        .slot.dipilih small { color: #d1fae5; }

        .slot.terkunci {
            background: #f1f5f9;
            color: #94a3b8;
            cursor: not-allowed;
            text-decoration: line-through;
        }

        .slot.terkunci small { text-decoration: none; }

        .legenda {
            display: flex;
            gap: 16px;
            font-size: 13px;
            color: #64748b;
            margin-top: 10px;
            flex-wrap: wrap;
        }

        .legenda span::before {
            content: "";
            display: inline-block;
            width: 12px;
            height: 12px;
            border-radius: 3px;
            margin-right: 6px;
            vertical-align: -1px;
        }

        .lg-kosong::before { border: 1px solid #cbd5e1; background: white; }
        .lg-pilih::before { background: #10b981; }
        .lg-terkunci::before { background: #e2e8f0; }

        .daftar-terisi {
            margin: 8px 0 0;
            padding-left: 18px;
            font-size: 14px;
            color: #475569;
        }

        .total {
            font-size: 24px;
            font-weight: bold;
            color: #0f172a;
            margin: 12px 0;
        }

        .ringkasan .tombol { width: 100%; }
    </style>

    @if ($vehicles->isEmpty())
        <div class="kosong">Belum ada kendaraan yang tersedia untuk dibooking.</div>
    @else
        <form method="POST" action="{{ route('appointments.store') }}" id="formBooking" class="booking">
            @csrf

            <div>
                <div class="kotak">
                    <h2>1. Unit & tanggal</h2>
                    <div class="form-baris">
                        <div>
                            <label for="vehicle_id">Kendaraan</label>
                            <select id="vehicle_id" name="vehicle_id" required>
                                @foreach ($vehicles as $v)
                                    <option value="{{ $v->id }}" data-harga="{{ $v->price_per_day }}"
                                        @selected(old('vehicle_id', $selectedVehicleId) == $v->id)>
                                        {{ $v->name }} — Rp {{ number_format($v->price_per_day, 0, ',', '.') }}/hari
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="pickup_date">Tanggal ambil</label>
                            <input type="date" id="pickup_date" name="pickup_date" required
                                   min="{{ now()->format('Y-m-d') }}"
                                   value="{{ old('pickup_date', now()->addDay()->format('Y-m-d')) }}">
                        </div>
                        <div>
                            <label for="days">Lama sewa</label>
                            <select id="days" name="days" required>
                                @for ($i = 1; $i <= 14; $i++)
                                    <option value="{{ $i }}" @selected(old('days', 1) == $i)>{{ $i }} hari</option>
                                @endfor
                            </select>
                        </div>
                    </div>
                </div>

                <div class="kotak">
                    <h2>2. Pilih jam serah-terima</h2>
                    <p class="teks-abu" id="infoSlot">Memuat slot...</p>
                    <div class="slot-grid" id="slotGrid"></div>
                    <input type="hidden" name="pickup_time" id="pickup_time" value="{{ old('pickup_time') }}">
                    <div class="legenda">
                        <span class="lg-kosong">Kosong</span>
                        <span class="lg-pilih">Dipilih</span>
                        <span class="lg-terkunci">Terisi / sudah lewat</span>
                    </div>
                </div>

                <div class="kotak">
                    <h2>Jadwal unit ini yang sudah terisi</h2>
                    <div id="daftarTerisi" class="teks-abu">-</div>
                </div>
            </div>

            <div class="kotak ringkasan">
                <h2>Ringkasan</h2>
                <div class="baris-info"><span>Unit</span><span id="rUnit">-</span></div>
                <div class="baris-info"><span>Ambil</span><span id="rAmbil">Pilih jam dulu</span></div>
                <div class="baris-info"><span>Kembali</span><span id="rKembali">-</span></div>
                <div class="baris-info"><span>Lama sewa</span><span id="rHari">-</span></div>
                <div class="total" id="rTotal">Rp 0</div>
                <button type="submit" class="tombol tombol-hijau" id="btnBooking" disabled>Booking & Lanjut Bayar</button>
                <p class="teks-abu">Setelah booking, kamu punya {{ config('services.payment.expiry_minutes', 30) }} menit untuk membayar. Lewat dari itu booking batal otomatis.</p>
            </div>
        </form>
    @endif

    <script>
        // ===== Smart Slot Picker (KAN-9) =====
        var urlSlot = "{{ route('appointments.slots') }}";
        var selectUnit = document.getElementById('vehicle_id');
        var inputTanggal = document.getElementById('pickup_date');
        var selectHari = document.getElementById('days');
        var inputJam = document.getElementById('pickup_time');
        var slotGrid = document.getElementById('slotGrid');
        var tombolBooking = document.getElementById('btnBooking');
        var hargaPerHari = 0;
        var dataSlot = [];

        function rupiah(angka) {
            return 'Rp ' + Math.round(angka).toLocaleString('id-ID');
        }

        function formatTanggal(teks) {
            // "2026-12-10 09:00" -> "10 Des 2026 09:00"
            var d = new Date(teks.replace(' ', 'T'));
            return d.toLocaleDateString('id-ID', { day: 'numeric', month: 'short', year: 'numeric' })
                + ' ' + teks.substring(11, 16);
        }

        function updateRingkasan() {
            var hari = parseInt(selectHari.value);
            document.getElementById('rUnit').textContent = selectUnit.options[selectUnit.selectedIndex].text.split(' — ')[0];
            document.getElementById('rHari').textContent = hari + ' hari';
            document.getElementById('rTotal').textContent = rupiah(hargaPerHari * hari);

            var slot = null;
            for (var i = 0; i < dataSlot.length; i++) {
                if (dataSlot[i].time === inputJam.value && dataSlot[i].available) {
                    slot = dataSlot[i];
                }
            }

            if (slot) {
                document.getElementById('rAmbil').textContent = formatTanggal(inputTanggal.value + ' ' + slot.time);
                document.getElementById('rKembali').textContent = formatTanggal(slot.return_at);
                tombolBooking.disabled = false;
            } else {
                inputJam.value = '';
                document.getElementById('rAmbil').textContent = 'Pilih jam dulu';
                document.getElementById('rKembali').textContent = '-';
                tombolBooking.disabled = true;
            }
        }

        function gambarSlot() {
            slotGrid.innerHTML = '';
            var jumlahKosong = 0;

            dataSlot.forEach(function (slot) {
                var tombol = document.createElement('button');
                tombol.type = 'button';
                tombol.className = 'slot';
                tombol.innerHTML = slot.time + '<small>' + (slot.available ? 'Kosong' : slot.reason) + '</small>';

                if (!slot.available) {
                    tombol.className += ' terkunci';
                    tombol.disabled = true;
                } else {
                    jumlahKosong++;
                    if (slot.time === inputJam.value) {
                        tombol.className += ' dipilih';
                    }
                    tombol.onclick = function () {
                        inputJam.value = slot.time;
                        gambarSlot();
                        updateRingkasan();
                    };
                }

                slotGrid.appendChild(tombol);
            });

            document.getElementById('infoSlot').textContent = jumlahKosong > 0
                ? jumlahKosong + ' slot tersedia. Slot abu-abu sudah terkunci otomatis.'
                : 'Tidak ada slot kosong di tanggal ini untuk lama sewa tersebut. Coba tanggal lain.';
        }

        function muatSlot() {
            document.getElementById('infoSlot').textContent = 'Memuat slot...';
            var url = urlSlot + '?vehicle_id=' + selectUnit.value + '&date=' + inputTanggal.value + '&days=' + selectHari.value;

            fetch(url, { headers: { 'Accept': 'application/json' } })
                .then(function (res) { return res.json(); })
                .then(function (data) {
                    hargaPerHari = data.price_per_day;
                    dataSlot = data.slots;

                    var daftar = document.getElementById('daftarTerisi');
                    if (data.booked.length === 0) {
                        daftar.textContent = 'Belum ada booking, semua jadwal masih kosong.';
                    } else {
                        var html = '<ul class="daftar-terisi">';
                        data.booked.forEach(function (b) {
                            html += '<li>' + b.from + ' s/d ' + b.to + '</li>';
                        });
                        daftar.innerHTML = html + '</ul>';
                    }

                    gambarSlot();
                    updateRingkasan();
                })
                .catch(function () {
                    document.getElementById('infoSlot').textContent = 'Gagal memuat slot. Muat ulang halaman.';
                });
        }

        if (selectUnit) {
            selectUnit.onchange = muatSlot;
            inputTanggal.onchange = muatSlot;
            selectHari.onchange = muatSlot;
            muatSlot();
        }
    </script>
@endsection