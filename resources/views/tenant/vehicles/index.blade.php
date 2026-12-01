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
    </style>

    <div class="katalog">
        <p class="katalog-info">Menampilkan {{ count($vehicles) }} kendaraan</p>

        @if (count($vehicles) == 0)
            <div class="kosong">Belum ada kendaraan yang tersedia.</div>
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

                            <div class="kartu-tipe">{{ $vehicle['type'] }}</div>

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