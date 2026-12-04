<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Katalog Kendaraan
        </h2>
    </x-slot>

    <style>
        .katalog {
            max-width: 1100px;
            margin: 0 auto;
            padding: 32px 16px;
        }

        .katalog-info {
            color: #64748b;
            font-size: 14px;
            margin-bottom: 20px;
        }

        .grid-kendaraan {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
        }

        .kartu {
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.05);
        }

        .kartu:hover {
            box-shadow: 0 6px 16px rgba(0, 0, 0, 0.10);
        }

        .kartu-foto {
            height: 150px;
            background: #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 56px;
        }

        .kartu-isi {
            padding: 16px;
        }

        .kartu-atas {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 4px;
        }

        .kartu-nama {
            font-size: 18px;
            font-weight: bold;
            color: #0f172a;
        }

        .kartu-tipe {
            font-size: 14px;
            color: #64748b;
            margin-bottom: 12px;
        }

        .kartu-harga {
            font-size: 16px;
            font-weight: bold;
            color: #0f172a;
        }

        .kartu-harga span {
            font-size: 13px;
            font-weight: normal;
            color: #64748b;
        }

        .status {
            font-size: 12px;
            font-weight: bold;
            padding: 4px 10px;
            border-radius: 20px;
        }

        .status-tersedia {
            background: #d1fae5;
            color: #065f46;
        }

        .status-disewa {
            background: #f1f5f9;
            color: #64748b;
        }

        .tombol-detail {
            display: block;
            text-align: center;
            margin-top: 14px;
            padding: 10px;
            background: #10b981;
            color: white;
            border-radius: 8px;
            font-weight: bold;
            text-decoration: none;
        }

        .tombol-detail:hover {
            background: #059669;
        }

        .kosong {
            text-align: center;
            color: #64748b;
            padding: 40px;
            background: white;
            border-radius: 12px;
        }

        /* ===== KAN-7: Filter & pencarian ===== */
        .filter {
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 16px;
            margin-bottom: 20px;
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
            gap: 12px;
            align-items: end;
        }

        .filter label {
            display: block;
            font-size: 13px;
            color: #64748b;
            margin-bottom: 4px;
        }

        .filter input,
        .filter select {
            width: 100%;
            padding: 9px 10px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            font-size: 14px;
            background: white;
        }

        .filter-cari {
            grid-column: 1 / -1;
        }

        .filter-tombol {
            display: flex;
            gap: 8px;
        }

        .btn-cari {
            flex: 1;
            padding: 10px;
            background: #0f172a;
            color: white;
            border: none;
            border-radius: 8px;
            font-weight: bold;
            cursor: pointer;
        }

        .btn-reset {
            padding: 10px 14px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            color: #0f172a;
            text-decoration: none;
            font-size: 14px;
            background: white;
        }

        .kartu-spek {
            font-size: 13px;
            color: #64748b;
            margin-bottom: 12px;
        }
    </style>

    <div class="katalog">
        {{-- ===== Form filter & pencarian (KAN-7) ===== --}}
        <form method="GET" action="{{ route('vehicles.index') }}" class="filter">
            <div class="filter-cari">
                <label for="q">Cari kendaraan</label>
                <input type="search" id="q" name="q" value="{{ request('q') }}" placeholder="Ketik nama, merk, atau plat nomor...">
            </div>

            <div>
                <label for="type">Tipe</label>
                <select id="type" name="type">
                    <option value="">Semua tipe</option>
                    @foreach ($types as $type)
                        <option value="{{ $type }}" @selected(request('type') == $type)>{{ $type }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="transmission">Transmisi</label>
                <select id="transmission" name="transmission">
                    <option value="">Semua</option>
                    @foreach ($transmissions as $tr)
                        <option value="{{ $tr }}" @selected(request('transmission') == $tr)>{{ $tr == 'automatic' ? 'Otomatis' : ($tr == 'manual' ? 'Manual' : ucfirst($tr)) }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="seats">Kursi minimal</label>
                <select id="seats" name="seats">
                    <option value="">Bebas</option>
                    @foreach ([2, 4, 5, 7] as $kursi)
                        <option value="{{ $kursi }}" @selected(request('seats') == $kursi)>{{ $kursi }} kursi</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="status">Ketersediaan</label>
                <select id="status" name="status">
                    <option value="">Semua</option>
                    <option value="available" @selected(request('status') == 'available')>Hanya yang tersedia</option>
                </select>
            </div>

            <div>
                <label for="sort">Urutkan</label>
                <select id="sort" name="sort">
                    <option value="">Nama A-Z</option>
                    <option value="harga_murah" @selected(request('sort') == 'harga_murah')>Harga termurah</option>
                    <option value="harga_mahal" @selected(request('sort') == 'harga_mahal')>Harga termahal</option>
                </select>
            </div>

            <div class="filter-tombol">
                <button type="submit" class="btn-cari">Terapkan</button>
                <a href="{{ route('vehicles.index') }}" class="btn-reset">Reset</a>
            </div>
        </form>

        <p class="katalog-info">Menampilkan {{ count($vehicles) }} dari {{ $totalSemua }} kendaraan</p>

        @if ($totalSemua == 0)
            <div class="kosong">Belum ada kendaraan yang tersedia.</div>
        @elseif (count($vehicles) == 0)
            <div class="kosong">Tidak ada kendaraan yang cocok dengan pencarian. Coba ubah filter atau klik Reset.</div>
        @else
            <div class="grid-kendaraan">
                @foreach ($vehicles as $vehicle)
                    <div class="kartu">
                        <div class="kartu-foto">🚗</div>

                        <div class="kartu-isi">
                            <div class="kartu-atas">
                                <div class="kartu-nama">{{ $vehicle['name'] }}</div>

                                @if ($vehicle['status'] == 'available')
                                    <span class="status status-tersedia">Tersedia</span>
                                @else
                                    <span class="status status-disewa">Disewa</span>
                                @endif
                            </div>

                            <div class="kartu-tipe">{{ $vehicle['brand'] }} · {{ $vehicle['type'] }}</div>
                            <div class="kartu-spek">{{ $vehicle['transmission'] == 'automatic' ? 'Otomatis' : 'Manual' }} · {{ $vehicle['seats'] }} kursi</div>

                            <div class="kartu-harga">
                                Rp {{ number_format($vehicle['price_per_day'], 0, ',', '.') }}
                                <span>/ hari</span>
                            </div>

                            <a href="{{ route('vehicles.show', $vehicle['id']) }}" class="tombol-detail">
                                Lihat Detail
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
    </div>
</x-app-layout>