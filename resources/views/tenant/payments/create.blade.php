@extends('layouts.app')

@section('title', 'Checkout Pembayaran')

{{-- ===== KAN-11: Sticky Countdown Banner (warna amber #F59E0B) ===== --}}
@section('countdown')
    <div class="countdown-banner" id="countdownBanner">
        Selesaikan pembayaran dalam <span id="sisaWaktu">--:--</span> sebelum booking dibatalkan otomatis
    </div>
@endsection

@section('heading', 'Checkout Pembayaran')
@section('subheading', 'Booking ' . $appointment->booking_code)

@section('content')
    @include('tenant.partials.style')

    <style>
        .checkout {
            display: grid;
            grid-template-columns: 1fr;
            gap: 16px;
        }

        @media (min-width: 900px) {
            .checkout { grid-template-columns: 3fr 2fr; }
        }

        .total-bayar {
            font-size: 28px;
            font-weight: bold;
            color: #0f172a;
            margin: 6px 0 16px;
        }

        .rekening {
            background: #f8fafc;
            border: 1px dashed #cbd5e1;
            border-radius: 10px;
            padding: 14px;
            margin-bottom: 14px;
            font-size: 14px;
        }

        .rekening b {
            font-size: 18px;
            letter-spacing: 1px;
        }

        .bayar .tombol {
            width: 100%;
            margin-bottom: 8px;
        }

        .waktu-habis {
            background: #fee2e2 !important;
            color: #991b1b !important;
        }
    </style>

    <div class="checkout">
        <div class="kotak">
            <h2>Ringkasan booking</h2>
            <div class="baris-info"><span>Kode booking</span><span>{{ $appointment->booking_code }}</span></div>
            <div class="baris-info"><span>Unit</span><span>{{ $appointment->vehicle->name }}</span></div>
            <div class="baris-info"><span>Plat</span><span>{{ $appointment->vehicle->plate_number }}</span></div>
            <div class="baris-info"><span>Ambil</span><span>{{ $appointment->pickup_at->format('d/m/Y H:i') }}</span></div>
            <div class="baris-info"><span>Kembali</span><span>{{ $appointment->return_at->format('d/m/Y H:i') }}</span></div>
            <div class="baris-info"><span>Harga per hari</span><span>Rp {{ number_format($appointment->vehicle->price_per_day, 0, ',', '.') }}</span></div>
            <div class="baris-info"><span>Batas bayar</span><span>{{ $payment->expires_at->format('d/m/Y H:i') }}</span></div>
        </div>

        <div class="kotak bayar">
            <h2>Total pembayaran</h2>
            <div class="total-bayar">Rp {{ number_format($payment->amount, 0, ',', '.') }}</div>

            @if ($payment->gateway === 'midtrans' && $payment->snap_token)
                {{-- ===== KAN-12: Midtrans Snap (sandbox) ===== --}}
                <button type="button" class="tombol tombol-hijau" id="btnBayar">Bayar Sekarang</button>
                <p class="teks-abu">Bisa bayar pakai Virtual Account, QRIS, GoPay, atau kartu. Status otomatis berubah setelah pembayaran berhasil.</p>
                <a href="{{ route('payments.show', $payment->id) }}" class="tombol tombol-putih">Lihat status pembayaran</a>

                <script src="{{ $snapJsUrl }}" data-client-key="{{ $clientKey }}"></script>
                <script>
                    document.getElementById('btnBayar').onclick = function () {
                        window.snap.pay('{{ $payment->snap_token }}', {
                            onSuccess: function () { window.location = "{{ route('payments.show', $payment->id) }}"; },
                            onPending: function () { window.location = "{{ route('payments.show', $payment->id) }}"; },
                            onError: function () { alert('Pembayaran gagal, silakan coba lagi.'); }
                        });
                    };
                </script>
            @else
                {{-- ===== Pembayaran manual (dipakai kalau Midtrans belum diatur) ===== --}}
                <div class="rekening">
                    Transfer ke rekening:<br>
                    <b>BCA 123 456 7890</b><br>
                    a.n. Rent Vehicle Indonesia<br>
                    Nominal tepat: <b>Rp {{ number_format($payment->amount, 0, ',', '.') }}</b>
                </div>
                <form method="POST" action="{{ route('payments.store') }}">
                    @csrf
                    <input type="hidden" name="appointment_id" value="{{ $appointment->id }}">
                    <button type="submit" class="tombol tombol-hijau" id="btnBayar">Saya Sudah Transfer</button>
                </form>
                <p class="teks-abu">Setelah klik, admin akan mengecek dan menyetujui pembayaran. QR Pass terbit setelah disetujui.</p>
            @endif
        </div>
    </div>

    <script>
        // ===== Countdown real-time =====
        // waktu habis diambil dari server (expires_at), dihitung mundur tiap detik
        var batasWaktu = parseInt('{{ $payment->expires_at->timestamp }}') * 1000;
        var selisihJamServer = Date.now() - parseInt('{{ now()->timestamp }}') * 1000;

        function tampilkanSisaWaktu() {
            var sisa = batasWaktu - (Date.now() - selisihJamServer);

            if (sisa <= 0) {
                document.getElementById('sisaWaktu').textContent = '00:00';
                document.getElementById('countdownBanner').className = 'countdown-banner waktu-habis';
                document.getElementById('countdownBanner').textContent = 'Waktu pembayaran habis. Booking dibatalkan otomatis...';
                var tombol = document.getElementById('btnBayar');
                if (tombol) { tombol.disabled = true; }
                clearInterval(timer);
                // muat ulang, server akan membatalkan booking & menampilkan statusnya
                setTimeout(function () { window.location.reload(); }, 2000);
                return;
            }

            var menit = Math.floor(sisa / 60000);
            var detik = Math.floor((sisa % 60000) / 1000);
            document.getElementById('sisaWaktu').textContent =
                (menit < 10 ? '0' : '') + menit + ':' + (detik < 10 ? '0' : '') + detik;
        }

        var timer = setInterval(tampilkanSisaWaktu, 1000);
        tampilkanSisaWaktu();
    </script>
@endsection