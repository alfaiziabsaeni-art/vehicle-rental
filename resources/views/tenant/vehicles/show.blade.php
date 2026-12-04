<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Detail Kendaraan
        </h2>
    </x-slot>

    <style>
        .detail {
            max-width: 900px;
            margin: 0 auto;
            padding: 32px 16px;
        }

        .link-kembali {
            display: inline-block;
            color: #10b981;
            text-decoration: none;
            font-size: 14px;
            margin-bottom: 16px;
        }

        .link-kembali:hover {
            text-decoration: underline;
        }

        .detail-kotak {
            background: white;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            overflow: hidden;
            display: flex;
            flex-wrap: wrap;
        }

        .detail-foto {
            flex: 1;
            min-width: 280px;
            min-height: 260px;
            background: #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 96px;
        }

        .detail-isi {
            flex: 1;
            min-width: 280px;
            padding: 24px;
        }

        .detail-nama {
            font-size: 26px;
            font-weight: bold;
            color: #0f172a;
        }

        .detail-tipe {
            font-size: 15px;
            color: #64748b;
            margin-top: 4px;
            margin-bottom: 16px;
        }

        .status {
            display: inline-block;
            font-size: 12px;
            font-weight: bold;
            padding: 4px 10px;
            border-radius: 20px;
            margin-bottom: 20px;
        }

        .status-tersedia {
            background: #d1fae5;
            color: #065f46;
        }

        .status-disewa {
            background: #f1f5f9;
            color: #64748b;
        }

        .tabel-info {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 24px;
        }

        .tabel-info td {
            padding: 10px 0;
            border-bottom: 1px solid #f1f5f9;
            font-size: 15px;
        }

        .tabel-info td:first-child {
            color: #64748b;
            width: 45%;
        }

        .tabel-info td:last-child {
            color: #0f172a;
            font-weight: bold;
        }

        .tombol {
            display: block;
            text-align: center;
            padding: 12px;
            border-radius: 8px;
            font-weight: bold;
            text-decoration: none;
        }

        .tombol-pilih {
            background: #10b981;
            color: white;
        }

        .tombol-pilih:hover {
            background: #059669;
        }

        .deskripsi {
            color: #475569;
            font-size: 14px;
            margin: 0 0 20px;
        }

        .tombol-mati {
            background: #e2e8f0;
            color: #94a3b8;
            cursor: not-allowed;
        }
    </style>

    <div class="detail">
        <a href="{{ route('vehicles.index') }}" class="link-kembali">← Kembali ke katalog</a>

        <div class="detail-kotak">
            <div class="detail-foto">🚗</div>

            <div class="detail-isi">
                <div class="detail-nama">{{ $vehicle['name'] }}</div>
                <div class="detail-tipe">{{ $vehicle['type'] }}</div>

                @if ($vehicle['status'] == 'available')
                    <span class="status status-tersedia">Tersedia</span>
                @else
                    <span class="status status-disewa">Sedang Disewa</span>
                @endif

                <table class="tabel-info">
                    <tr>
                        <td>Kode Unit</td>
                        <td>#{{ $vehicle['id'] }}</td>
                    </tr>
                    <tr>
                        <td>Tipe Kendaraan</td>
                        <td>{{ $vehicle['type'] }}</td>
                    </tr>
                    <tr>
                        <td>Merk</td>
                        <td>{{ $vehicle['brand'] }}</td>
                    </tr>
                    <tr>
                        <td>Plat Nomor</td>
                        <td>{{ $vehicle['plate_number'] }}</td>
                    </tr>
                    <tr>
                        <td>Transmisi</td>
                        <td>{{ $vehicle['transmission'] == 'automatic' ? 'Otomatis (automatic)' : 'Manual' }}</td>
                    </tr>
                    <tr>
                        <td>Jumlah Kursi</td>
                        <td>{{ $vehicle['seats'] }} kursi</td>
                    </tr>
                    <tr>
                        <td>Harga Sewa</td>
                        <td>Rp {{ number_format($vehicle['price_per_day'], 0, ',', '.') }} / hari</td>
                    </tr>
                </table>

                @if ($vehicle['description'])
                    <p class="deskripsi">{{ $vehicle['description'] }}</p>
                @endif

                @if ($vehicle['status'] == 'available')
                    <a href="{{ route('appointments.create', ['vehicle_id' => $vehicle['id']]) }}" class="tombol tombol-pilih">Pilih Jadwal</a>
                @else
                    <span class="tombol tombol-mati">Belum Bisa Disewa</span>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>