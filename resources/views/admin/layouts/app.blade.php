<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Admin') — Sportainment Rabbani</title>

    <link rel="icon" href="{{ asset('assets/img/logo-sportainment-bg.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo+Black&family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="{{ asset('assets/css/admin.css') }}" rel="stylesheet">
    @stack('styles')
</head>
<body>

<div class="adm-shell">

    <div class="adm-sidebar-backdrop" id="admSidebarBackdrop" hidden></div>

    <aside class="adm-sidebar" id="admSidebar">
        <a class="adm-brand" href="{{ route('admin.dashboard') }}">
            <img src="{{ asset('assets/img/logo-sportainment.png') }}" alt="Sportainment Rabbani">
            <span>
                <small>Operations</small>
            </span>
        </a>
        <nav class="adm-nav" aria-label="Navigasi admin">
            @php
                $u = auth()->user();
                $can = fn (string $p) => $u?->hasPermission($p) ?? false;
            @endphp

            <span class="adm-nav-label">Ringkasan</span>
            @if ($can('sportainment.dashboard'))
                <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'active' : '' }}">
                    <i class="fa-solid fa-gauge-high"></i> Dashboard
                </a>
            @endif

            @if ($can('sportainment.booking') || $can('sportainment.jadwal') || $can('sportainment.lapangan') || $can('sportainment.sesi'))
                <span class="adm-nav-label">Operasional</span>
            @endif
            @if ($can('sportainment.booking'))
                <a href="{{ route('admin.booking.index') }}" class="{{ request()->routeIs('admin.booking.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-receipt"></i> Booking
                    @if (($navPending ?? 0) > 0)
                        <span class="badge-count">{{ $navPending }}</span>
                    @endif
                </a>
            @endif
            @if ($can('sportainment.jadwal'))
                <a href="{{ route('admin.jadwal.index') }}" class="{{ request()->routeIs('admin.jadwal.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-calendar-days"></i> Jadwal &amp; Blokir
                </a>
            @endif
            @if ($can('sportainment.lapangan'))
                <a href="{{ route('admin.lapangan.index') }}" class="{{ request()->routeIs('admin.lapangan.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-layer-group"></i> Lapangan
                </a>
            @endif
            @if ($can('sportainment.sesi'))
                <a href="{{ route('admin.sesi.index') }}" class="{{ request()->routeIs('admin.sesi.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-clock"></i> Sesi &amp; Harga
                </a>
            @endif

            @if ($can('sportainment.crm') || $can('sportainment.user'))
                <span class="adm-nav-label">Pelanggan</span>
            @endif
            @if ($can('sportainment.crm'))
                <a href="{{ route('admin.crm.index') }}" class="{{ request()->routeIs('admin.crm.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-handshake"></i> CRM
                    @if (($navFollowUp ?? 0) > 0)
                        <span class="badge-count">{{ $navFollowUp }}</span>
                    @endif
                </a>
            @endif
            @if ($can('sportainment.user'))
                <a href="{{ route('admin.user.index') }}" class="{{ request()->routeIs('admin.user.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-users"></i> Pengguna
                </a>
            @endif

            @if ($can('sportainment.artikel') || $can('sportainment.diskon'))
                <span class="adm-nav-label">Konten</span>
            @endif
            @if ($can('sportainment.artikel'))
                <a href="{{ route('admin.artikel.index') }}" class="{{ request()->routeIs('admin.artikel.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-newspaper"></i> Artikel
                </a>
            @endif
            @if ($can('sportainment.diskon'))
                <a href="{{ route('admin.diskon.index') }}" class="{{ request()->routeIs('admin.diskon.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-ticket"></i> Voucher
                </a>
            @endif

            <span class="adm-nav-label">Lainnya</span>
            @if ($can('system.users'))
                <a href="{{ route('admin.role.index') }}" class="{{ request()->routeIs('admin.role.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-user-shield"></i> User &amp; Role
                </a>
            @endif
            <a href="{{ route('admin.aqwa.dashboard') }}" class="aq-switch-link">
                <i class="fa-solid fa-dumbbell"></i> Admin AQWA
                <i class="fa-solid fa-arrow-right" style="margin-left:auto;font-size:10px;opacity:.6"></i>
            </a>
        </nav>

        <div class="adm-sidebar-foot">
            <div>Sportainment Rabbani</div>
            <div>Admin Console v2</div>
        </div>
    </aside>

    <div class="adm-main">
        <header class="adm-topbar">
            <button type="button" class="adm-burger" id="admBurger" aria-label="Buka menu">
                <i class="fa-solid fa-bars"></i>
            </button>

            <div>
                <div class="crumb">@yield('crumb', 'Admin')</div>
                <h1>@yield('heading', 'Dashboard')</h1>
            </div>

            <div class="adm-topbar-actions">
                <a class="adm-btn adm-btn-ghost adm-btn-sm" href="{{ route('home') }}" target="_blank" rel="noopener">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i> Lihat Situs
                </a>

                <div class="adm-user">
                    <span class="avatar">{{ strtoupper(substr(auth()->user()->name ?? 'A', 0, 1)) }}</span>
                    <span>{{ \Illuminate\Support\Str::limit(auth()->user()->name ?? 'Admin', 16) }}</span>
                </div>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="adm-btn adm-btn-ghost adm-btn-sm" title="Keluar">
                        <i class="fa-solid fa-right-from-bracket"></i>
                    </button>
                </form>
            </div>
        </header>

        <main class="adm-content">
            @if (session('success'))
                <div class="adm-alert adm-alert-success"><i class="fa-solid fa-circle-check"></i><span>{{ session('success') }}</span></div>
            @endif
            @if (session('error'))
                <div class="adm-alert adm-alert-danger"><i class="fa-solid fa-circle-exclamation"></i><span>{{ session('error') }}</span></div>
            @endif
            @if (session('warning'))
                <div class="adm-alert adm-alert-warning"><i class="fa-solid fa-triangle-exclamation"></i><span>{{ session('warning') }}</span></div>
            @endif
            @if (session('info'))
                <div class="adm-alert adm-alert-info"><i class="fa-solid fa-circle-info"></i><span>{{ session('info') }}</span></div>
            @endif
            @if ($errors->any())
                <div class="adm-alert adm-alert-danger">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    <div>
                        <span>Periksa kembali isian berikut:</span>
                        <ul>
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            @yield('content')
        </main>
    </div>
</div>

<script>
(function () {
    var burger = document.getElementById('admBurger');
    var sidebar = document.getElementById('admSidebar');
    var backdrop = document.getElementById('admSidebarBackdrop');

    function setSidebar(open) {
        if (!sidebar) return;
        sidebar.classList.toggle('open', open);
        if (backdrop) backdrop.hidden = !open;
        if (burger) burger.setAttribute('aria-expanded', open ? 'true' : 'false');
    }

    if (burger && sidebar) {
        burger.setAttribute('aria-expanded', 'false');
        burger.addEventListener('click', function () {
            setSidebar(!sidebar.classList.contains('open'));
        });
    }

    if (backdrop) {
        backdrop.addEventListener('click', function () { setSidebar(false); });
    }

    document.querySelectorAll('.adm-nav a').forEach(function (link) {
        link.addEventListener('click', function () { setSidebar(false); });
    });

    document.querySelectorAll('[data-modal-open]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var target = document.getElementById(btn.dataset.modalOpen);
            if (target) target.classList.add('open');
        });
    });

    document.querySelectorAll('[data-modal-close]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var modal = btn.closest('.adm-modal');
            if (modal) modal.classList.remove('open');
        });
    });

    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape') {
            document.querySelectorAll('.adm-modal.open').forEach(function (m) {
                m.classList.remove('open');
            });
        }
    });

    document.querySelectorAll('form[data-confirm]').forEach(function (el) {
        el.addEventListener('submit', function (e) {
            if (!window.confirm(el.dataset.confirm)) e.preventDefault();
        });
    });
})();
</script>

@stack('scripts')
</body>
</html>
