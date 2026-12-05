@extends('layouts.app')

@section('title', 'Scan QR Pass')
@section('heading', 'Scan QR Pass')
@section('subheading', 'Arahkan kamera ke QR Pass di HP penyewa.')

@section('content')
    @include('tenant.partials.style')
    @include('admin.partials.style')

    <style>
        #kamera {
            width: 100%;
            max-width: 420px;
            margin: 0 auto 12px;
            border-radius: 12px;
            overflow: hidden;
            background: #0f172a;
        }

        .kotak-scan {
            max-width: 460px;
            margin: 0 auto;
            text-align: center;
        }

        .kotak-scan input {
            width: 100%;
            padding: 10px;
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            margin: 8px 0;
            box-sizing: border-box;
        }

        .kotak-scan .tombol {
            width: 100%;
        }
    </style>

    {{-- ===== KAN-60: scan QR (mobile-first) ===== --}}
    <div class="kotak kotak-scan">
        <div id="kamera"></div>
        <button type="button" id="tombol-kamera" class="tombol tombol-hijau">Nyalakan Kamera</button>
        <p class="teks-abu" id="info-kamera" style="margin-bottom: 18px;">Kamera butuh izin browser. Kalau nggak bisa, ketik kodenya di bawah.</p>

        <form method="POST" action="{{ route('fieldworker.scan.check') }}" id="form-scan">
            @csrf
            <label for="token"><b>Atau masukkan kode QR manual</b></label>
            <input type="text" id="token" name="token" value="{{ old('token') }}" placeholder="Kode token dari QR Pass" required>
            @error('token') <div class="salah" style="color: #b91c1c;">{{ $message }}</div> @enderror
            <button type="submit" class="tombol tombol-gelap">Cek Pass</button>
        </form>
    </div>

    <script src="{{ asset('js/html5-qrcode.min.js') }}"></script>
    <script>
        var tombol = document.getElementById('tombol-kamera');
        var info = document.getElementById('info-kamera');

        tombol.addEventListener('click', function () {
            if (typeof Html5Qrcode === 'undefined') {
                info.textContent = 'Library scanner belum ada. Pakai input manual dulu.';
                return;
            }

            var scanner = new Html5Qrcode('kamera');
            tombol.style.display = 'none';
            info.textContent = 'Mencari QR...';

            scanner.start(
                { facingMode: 'environment' },
                { fps: 10, qrbox: 220 },
                function (hasil) {
                    // isi QR bisa berupa link .../pass/TOKEN atau token-nya langsung
                    var token = hasil.split('/').pop();
                    scanner.stop();
                    document.getElementById('token').value = token;
                    document.getElementById('form-scan').submit();
                }
            ).catch(function () {
                tombol.style.display = 'inline-block';
                info.textContent = 'Kamera nggak bisa dibuka. Pakai input manual ya.';
            });
        });
    </script>
@endsection