{{--
    Layout utama: Rent Vehicles Management System ("Fast & Transparent Rental")
    Dipakai oleh 3 peran: tenant, admin, field_worker.

    Slot yang tersedia untuk halaman anak:
      @section('title')      -> judul halaman
      @section('countdown')  -> Sticky Countdown Banner (halaman pembayaran Tenant)
      @section('content')    -> isi halaman
      @push('styles') / @push('scripts')

    Kompatibel juga dengan halaman bawaan Breeze (<x-app-layout> + $header + $slot).

    Asumsi: model User punya kolom `role` (tenant | admin | field_worker).
--}}
@php
    $user = auth()->user();
    $role = $user->role ?? 'tenant';

    $roleLabel = [
        'tenant'       => 'Penyewa',
        'admin'        => 'Admin',
        'field_worker' => 'Petugas Lapangan',
    ][$role] ?? 'Penyewa';

    // [label, nama route, pola route aktif, ikon]
    $menus = [
        'tenant' => [
            ['Katalog Kendaraan', 'vehicles.index',      'vehicles.*',           'car'],
            ['Booking Saya',      'appointments.index',  'appointments.*',       'calendar'],
            ['Pembayaran',        'payments.index',      'payments.*',           'wallet'],
            ['QR Pass',           'passes.index',        'passes.*',             'qr'],
            ['Form Registrasi',   'register-forms.index', 'register-forms.*',    'form'],
            ['Profil Saya',       'profile.edit',        'profile.*',            'users'],
        ],
        'admin' => [
            ['Dashboard',         'admin.dashboard',     'admin.dashboard',      'grid'],
            ['Kendaraan',         'admin.vehicles.index','admin.vehicles.*',     'car'],
            ['Cek Ketersediaan',  'vehicles.availability','vehicles.availability','search'],
            ['Form Registrasi',   'admin.register-forms.index','admin.register-forms.*','form'],
            ['Appointment',       'admin.appointments.index','admin.appointments.*','calendar'],
            ['Transaksi',         'admin.payments.index','admin.payments.*',     'wallet'],
            ['Pengguna',          'admin.users.index',   'admin.users.*',        'users'],
        ],
        'field_worker' => [
            ['Jadwal Serah-Terima','fieldworker.appointments.index','fieldworker.appointments.*','calendar'],
            ['Scan QR Pass',      'fieldworker.scan',    'fieldworker.scan*',    'qr'],
            ['Cek Ketersediaan',  'vehicles.availability','vehicles.availability','search'],
            ['Riwayat Serah-Terima','fieldworker.history','fieldworker.history',  'clock'],
        ],
    ][$role] ?? [];

    // Ikon inline (stroke), agar tanpa dependensi library ikon.
    $icons = [
        'car'      => '<path d="M5 16l1.5-5A2 2 0 0 1 8.4 9.5h7.2a2 2 0 0 1 1.9 1.5L19 16M5 16h14M5 16v3m14-3v3M7.5 13h.01M16.5 13h.01"/>',
        'calendar' => '<rect x="4" y="5" width="16" height="15" rx="2"/><path d="M4 10h16M9 3v4m6-4v4"/>',
        'wallet'   => '<path d="M4 7a2 2 0 0 1 2-2h12v4M4 7v10a2 2 0 0 0 2 2h14V9H6a2 2 0 0 1-2-2zM16 14h.01"/>',
        'qr'       => '<path d="M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h2v2h-2zM18 18h2v2h-2zM14 20v-2M20 14v2"/>',
        'grid'     => '<path d="M4 4h7v7H4zM13 4h7v7h-7zM4 13h7v7H4zM13 13h7v7h-7z"/>',
        'users'    => '<circle cx="9" cy="8" r="3"/><path d="M3 19a6 6 0 0 1 12 0M16 5a3 3 0 0 1 0 6M18 19a5 5 0 0 0-3-4.6"/>',
        'clock'    => '<circle cx="12" cy="12" r="8"/><path d="M12 8v4l3 2"/>',
        'form'     => '<path d="M9 4h6a1 1 0 0 1 1 1v1H8V5a1 1 0 0 1 1-1zM8 6H6.5A1.5 1.5 0 0 0 5 7.5v12A1.5 1.5 0 0 0 6.5 21h11a1.5 1.5 0 0 0 1.5-1.5v-12A1.5 1.5 0 0 0 17.5 6H16M8.5 11h7M8.5 14.5h7M8.5 18h4"/>',
        'search'   => '<path d="M11 18a7 7 0 1 0 0-14 7 7 0 0 0 0 14zM20 20l-4-4"/>',
    ];
    $icon = fn ($name) => '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.($icons[$name] ?? '').'</svg>';
    $href = fn ($route) => \Illuminate\Support\Facades\Route::has($route) ? route($route) : '#';
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') · {{ config('app.name', 'Rent Vehicles') }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    <style>
        :root {
            --ink: #12202F;          /* sidebar & teks utama */
            --ink-soft: #1C2E42;
            --paper: #F5F7F8;        /* latar konten */
            --card: #FFFFFF;
            --line: #E2E8EC;
            --muted: #5F7080;
            --amber: #F59E0B;        /* countdown pembayaran */
            --emerald: #10B981;      /* aksi final / status aktif */
            --danger: #DC2626;
            --sidebar-w: 248px;
            --nav-h: 60px;
            --font: "Plus Jakarta Sans", system-ui, -apple-system, "Segoe UI", sans-serif;
        }
        *, *::before, *::after { box-sizing: border-box; }
        html { scroll-padding-top: calc(var(--nav-h) + 12px); }
        body {
            margin: 0; min-height: 100vh; display: flex; flex-direction: column;
            font: 400 15px/1.55 var(--font); color: var(--ink); background: var(--paper);
        }
        a { color: inherit; text-decoration: none; }
        :focus-visible { outline: 2px solid var(--emerald); outline-offset: 2px; }
        .ico { width: 20px; height: 20px; flex: none; }
        .sr-only { position: absolute; width: 1px; height: 1px; overflow: hidden; clip: rect(0 0 0 0); white-space: nowrap; }

        /* ---------- Navbar ---------- */
        .topbar {
            position: sticky; top: 0; z-index: 40; height: var(--nav-h);
            display: flex; align-items: center; gap: 12px; padding: 0 16px;
            background: var(--card); border-bottom: 1px solid var(--line);
        }
        .burger { display: inline-flex; padding: 8px; border: 0; background: none; color: var(--ink); border-radius: 8px; cursor: pointer; }
        .brand { display: flex; align-items: center; gap: 10px; font-weight: 700; letter-spacing: -.01em; }
        .brand-mark { width: 30px; height: 30px; border-radius: 8px; background: var(--ink); color: var(--emerald); display: grid; place-items: center; }
        .topbar-spacer { flex: 1; }
        .role-chip { font-size: 12px; font-weight: 600; padding: 4px 10px; border-radius: 999px; background: #E7F8F1; color: #0B7A57; }
        .user { display: flex; align-items: center; gap: 10px; }
        .avatar { width: 34px; height: 34px; border-radius: 50%; background: var(--ink); color: #fff; display: grid; place-items: center; font-weight: 600; font-size: 13px; }
        .user-name { display: none; font-weight: 500; }
        .btn-logout { border: 1px solid var(--line); background: var(--card); color: var(--ink); font: 500 13px var(--font); padding: 7px 12px; border-radius: 8px; cursor: pointer; }
        .btn-logout:hover { border-color: var(--ink); }

        /* ---------- Shell: sidebar + konten ---------- */
        .shell { flex: 1; display: flex; min-width: 0; }
        .sidebar {
            position: fixed; z-index: 50; top: 0; bottom: 0; left: 0; width: var(--sidebar-w);
            background: var(--ink); color: #C9D5DF; padding: 16px 12px;
            transform: translateX(-100%); transition: transform .2s ease; overflow-y: auto;
        }
        .sidebar.open { transform: none; }
        .sidebar .brand { color: #fff; padding: 4px 8px 18px; }
        .nav-group-label { font-size: 12px; color: #7E92A4; padding: 12px 10px 6px; }
        .nav-link {
            position: relative; display: flex; align-items: center; gap: 12px;
            padding: 10px 12px; margin-bottom: 2px; border-radius: 8px; font-weight: 500;
        }
        .nav-link:hover { background: var(--ink-soft); color: #fff; }
        .nav-link.active { background: var(--ink-soft); color: #fff; }
        .nav-link.active::before {
            content: ""; position: absolute; left: -12px; top: 8px; bottom: 8px; width: 3px;
            border-radius: 0 3px 3px 0; background: var(--emerald);
        }
        .scrim { position: fixed; inset: 0; z-index: 45; background: rgba(10,18,28,.5); display: none; }
        .scrim.show { display: block; }

        .main { flex: 1; min-width: 0; display: flex; flex-direction: column; }
        .page { flex: 1; width: 100%; max-width: 1200px; margin: 0 auto; padding: 20px 16px 32px; }
        .page-head { margin-bottom: 18px; }
        .page-head h1 { margin: 0; font-size: 22px; letter-spacing: -.01em; }
        .page-head p { margin: 4px 0 0; color: var(--muted); }

        /* Sticky Countdown Banner (halaman pembayaran Tenant) */
        .countdown-slot { position: sticky; top: var(--nav-h); z-index: 30; }
        .countdown-slot .countdown-banner { background: var(--amber); color: #3B2800; font-weight: 600; padding: 10px 16px; text-align: center; }

        /* Alert / flash */
        .flash { display: flex; gap: 10px; align-items: flex-start; padding: 12px 14px; margin-bottom: 14px; border-radius: 10px; border: 1px solid; font-size: 14px; }
        .flash.success { background: #ECFDF5; border-color: #A7F3D0; color: #065F46; }
        .flash.error   { background: #FEF2F2; border-color: #FECACA; color: #991B1B; }
        .flash.warning { background: #FFFBEB; border-color: #FDE68A; color: #92400E; }
        .flash ul { margin: 0; padding-left: 18px; }

        /* ---------- Footer ---------- */
        .footer { border-top: 1px solid var(--line); background: var(--card); padding: 16px; font-size: 13px; color: var(--muted); }
        .footer-inner { max-width: 1200px; margin: 0 auto; display: flex; flex-wrap: wrap; gap: 8px 24px; justify-content: space-between; }
        .footer a:hover { color: var(--ink); text-decoration: underline; }

        /* ---------- Desktop ---------- */
        @media (min-width: 992px) {
            .burger, .topbar .brand { display: none; }
            .sidebar { transform: none; }
            .scrim { display: none !important; }
            .shell { padding-left: var(--sidebar-w); }
            .topbar { padding: 0 28px; margin-left: var(--sidebar-w); }
            .user-name { display: inline; }
            .page { padding: 28px 28px 40px; }
            .footer { padding: 16px 28px; }
        }
        @media (prefers-reduced-motion: reduce) { .sidebar { transition: none; } }
    </style>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body>

    {{-- ===== Navbar ===== --}}
    <header class="topbar">
        <button class="burger" type="button" id="sidebarToggle" aria-label="Buka menu" aria-controls="sidebar" aria-expanded="false">
            <svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" aria-hidden="true"><path d="M4 7h16M4 12h16M4 17h16"/></svg>
        </button>
        <a href="{{ url('/') }}" class="brand">
            <span class="brand-mark">{!! $icon('car') !!}</span>
            <span>{{ config('app.name', 'Rent Vehicles') }}</span>
        </a>

        <div class="topbar-spacer"></div>

        @auth
            <span class="role-chip">{{ $roleLabel }}</span>
            <div class="user">
                <span class="avatar" aria-hidden="true">{{ strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                <span class="user-name">{{ $user->name }}</span>
            </div>
            <form method="POST" action="{{ \Illuminate\Support\Facades\Route::has('logout') ? route('logout') : '#' }}">
                @csrf
                <button type="submit" class="btn-logout">Keluar</button>
            </form>
        @else
            <a class="btn-logout" href="{{ \Illuminate\Support\Facades\Route::has('login') ? route('login') : '#' }}">Masuk</a>
        @endauth
    </header>

    <div class="shell">

        {{-- ===== Sidebar (menu mengikuti peran) ===== --}}
        <aside class="sidebar" id="sidebar" aria-label="Menu utama">
            <a href="{{ url('/') }}" class="brand">
                <span class="brand-mark">{!! $icon('car') !!}</span>
                <span>{{ config('app.name', 'Rent Vehicles') }}</span>
            </a>

            <nav>
                <div class="nav-group-label">Menu {{ $roleLabel }}</div>
                @foreach ($menus as [$label, $route, $pattern, $ico])
                    <a href="{{ $href($route) }}"
                       class="nav-link {{ request()->routeIs($pattern) ? 'active' : '' }}"
                       @if (request()->routeIs($pattern)) aria-current="page" @endif>
                        {!! $icon($ico) !!}
                        <span>{{ $label }}</span>
                    </a>
                @endforeach
            </nav>
        </aside>
        <div class="scrim" id="scrim"></div>

        {{-- ===== Konten ===== --}}
        <div class="main">
            @hasSection('countdown')
                <div class="countdown-slot">@yield('countdown')</div>
            @endif

            <main class="page" id="content">
                @if (session('success'))
                    <div class="flash success" role="status">{{ session('success') }}</div>
                @endif
                @if (session('warning'))
                    <div class="flash warning" role="status">{{ session('warning') }}</div>
                @endif
                @if (session('error'))
                    <div class="flash error" role="alert">{{ session('error') }}</div>
                @endif
                @if ($errors->any())
                    <div class="flash error" role="alert">
                        <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                    </div>
                @endif

                @hasSection('heading')
                    <div class="page-head">
                        <h1>@yield('heading')</h1>
                        @hasSection('subheading')<p>@yield('subheading')</p>@endif
                    </div>
                @endif

                {{-- Dukungan halaman bawaan Breeze (<x-slot name="header">) --}}
                @isset($header)
                    <div class="page-head">{{ $header }}</div>
                @endisset

                @yield('content')
                {{ $slot ?? '' }}
            </main>

            {{-- ===== Footer ===== --}}
            <footer class="footer">
                <div class="footer-inner">
                    <span>&copy; {{ date('Y') }} {{ config('app.name', 'Rent Vehicles Management System') }}. Fast &amp; Transparent Rental.</span>
                    <span>
                        <a href="#">Bantuan</a> &nbsp;&middot;&nbsp;
                        <a href="#">Syarat &amp; Ketentuan</a> &nbsp;&middot;&nbsp;
                        <a href="#">Kebijakan Privasi</a>
                    </span>
                </div>
            </footer>
        </div>
    </div>

    <script>
        (function () {
            var sidebar = document.getElementById('sidebar');
            var scrim = document.getElementById('scrim');
            var toggle = document.getElementById('sidebarToggle');

            function setOpen(open) {
                sidebar.classList.toggle('open', open);
                scrim.classList.toggle('show', open);
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            }
            toggle.addEventListener('click', function () { setOpen(!sidebar.classList.contains('open')); });
            scrim.addEventListener('click', function () { setOpen(false); });
            document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setOpen(false); });
        })();
    </script>
    @stack('scripts')
</body>
</html>