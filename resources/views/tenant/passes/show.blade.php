@extends('layouts.app')

@section('title', 'QR Pass ' . $appointment->booking_code)

@section('content')
    @include('tenant.partials.style')

    <style>
        /* ===== Digital QR Pass Card (mirip boarding pass) ===== */
        .pass {
            max-width: 420px;
            margin: 0 auto 16px;
            background: white;
            border-radius: 18px;
            overflow: hidden;
            border: 1px solid #e2e8f0;
            box-shadow: 0 10px 30px rgba(15, 23, 42, 0.10);
        }

        .pass-atas {
            background: #12202f;
            color: white;
            padding: 18px 22px;
        }

        .pass-atas small {
            color: #94a3b8;
            display: block;
            font-size: 12px;
        }

        .pass-atas .kode {
            font-size: 20px;
            font-weight: bold;
            letter-spacing: 1px;
        }

        .pass-status {
            float: right;
            background: #10b981;
            color: white;
            font-size: 12px;
            font-weight: bold;
            padding: 4px 10px;
            border-radius: 20px;
            margin-top: 6px;
        }

        .pass-rute {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 18px 22px 8px;
        }

        .pass-rute small {
            display: block;
            color: #64748b;
            font-size: 12px;
        }

        .pass-rute b {
            font-size: 18px;
            color: #0f172a;
        }

        .pass-rute .kanan {
            text-align: right;
        }

        .pass-panah {
            color: #10b981;
            font-size: 22px;
        }

        .pass-info {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            padding: 8px 22px 18px;
        }

        .pass-info small {
            display: block;
            color: #64748b;
            font-size: 12px;
        }

        .pass-info b {
            color: #0f172a;
            font-size: 14px;
        }

        /* garis sobek tiket */
        .pass-sobek {
            border-top: 2px dashed #cbd5e1;
            position: relative;
            margin: 0 14px;
        }

        .pass-qr {
            text-align: center;
            padding: 20px 22px 24px;
        }

        .pass-qr #qrcode img,
        .pass-qr #qrcode svg {
            display: block;
            margin: 0 auto;
            width: 220px;
            height: 220px;
        }

        .pass-qr p {
            color: #64748b;
            font-size: 13px;
            margin: 10px 0 0;
            word-break: break-all;
        }

        .pass-aksi {
            max-width: 420px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 8px;
        }

        .pass-aksi .tombol,
        .pass-aksi form .tombol {
            width: 100%;
        }

        /* Saat disimpan ke PDF / print: hanya kartu pass yang dicetak */
        @media print {
            .topbar, .sidebar, .footer, .pass-aksi, .flash, .no-print { display: none !important; }
            .shell { padding-left: 0 !important; }
            .pass { box-shadow: none; }
            body { background: white; }
        }
    </style>

    <div class="pass" id="kartuPass">
        <div class="pass-atas">
            <span class="pass-status">{{ $appointment->statusLabel() }}</span>
            <small>QR PASS · Rent Vehicle</small>
            <div class="kode">{{ $appointment->booking_code }}</div>
        </div>

        <div class="pass-rute">
            <div>
                <small>Ambil</small>
                <b>{{ $appointment->pickup_at->format('H:i') }}</b>
                <small>{{ $appointment->pickup_at->format('d/m/Y') }}</small>
            </div>
            <div class="pass-panah">→</div>
            <div class="kanan">
                <small>Kembali</small>
                <b>{{ $appointment->return_at->format('H:i') }}</b>
                <small>{{ $appointment->return_at->format('d/m/Y') }}</small>
            </div>
        </div>

        <div class="pass-info">
            <div><small>Penyewa</small><b>{{ $appointment->tenant->name }}</b></div>
            <div><small>Unit</small><b>{{ $appointment->vehicle->name }}</b></div>
            <div><small>Plat</small><b>{{ $appointment->vehicle->plate_number }}</b></div>
            <div><small>Total dibayar</small><b>Rp {{ number_format($appointment->total_price, 0, ',', '.') }}</b></div>
            @if ($payment)
                <div><small>No. tagihan</small><b>{{ $payment->gateway_order_id }}</b></div>
                <div><small>Lunas</small><b>{{ optional($payment->paid_at)->format('d/m/Y H:i') }}</b></div>
            @endif
        </div>

        <div class="pass-sobek"></div>

        <div class="pass-qr">
            <div id="qrcode"></div>
            <p>Tunjukkan QR ini ke petugas lapangan saat serah-terima.<br>{{ $appointment->qr_token }}</p>
        </div>
    </div>

    <div class="pass-aksi">
        <button type="button" class="tombol tombol-gelap" onclick="window.print()">Simpan PDF</button>
        <form method="POST" action="{{ route('passes.resend', $appointment->id) }}">
            @csrf
            <button type="submit" class="tombol tombol-hijau">Kirim ulang ke WhatsApp</button>
        </form>
    </div>

    <p class="teks-abu no-print" style="text-align: center; margin-top: 12px;">
        Tips: tombol "Simpan PDF" membuka jendela print, pilih tujuan "Save as PDF".
    </p>

    {{-- Library QR (MIT) disimpan di public/js supaya tidak perlu install apa-apa --}}
    <script src="{{ asset('js/qrcode-generator.js') }}"></script>
    <script>
        var qr = qrcode(0, 'M');           // 0 = ukuran otomatis, M = koreksi error sedang
        qr.addData('{{ $appointment->qr_token }}');
        qr.make();
        document.getElementById('qrcode').innerHTML = qr.createSvgTag({ cellSize: 6, margin: 2 });
    </script>
@endsection