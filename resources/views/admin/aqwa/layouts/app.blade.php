<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'AQWA Admin') — AQWA Gym</title>

    <link rel="icon" href="{{ asset('assets/img/logo-sportainment-bg.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Archivo+Black&family=DM+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" rel="stylesheet">
    <link href="{{ asset('assets/css/admin.css') }}" rel="stylesheet">
    <link href="{{ asset('assets/css/admin-aqwa.css') }}?v={{ @filemtime(public_path('assets/css/admin-aqwa.css')) ?: '1' }}" rel="stylesheet">
    @stack('styles')
</head>
<body class="aq-body">

<div class="adm-shell aq-shell">

    <div class="adm-sidebar-backdrop" id="admSidebarBackdrop" hidden></div>

    <aside class="adm-sidebar aq-sidebar" id="admSidebar">
        <a class="adm-brand aq-brand" href="{{ route('admin.aqwa.dashboard') }}">
            <img src="{{ asset('assets/img/logo-sportainment.png') }}" alt="AQWA Gym">
            <span>
                <small>AQWA Admin</small>
            </span>
        </a>

        <nav class="adm-nav" aria-label="Navigasi admin AQWA">
            @php
                $u = auth()->user();
                $can = fn (string $p) => $u?->hasPermission($p) ?? false;
            @endphp

            <span class="adm-nav-label">Ringkasan</span>
            @if ($can('aqwa.dashboard'))
                <a href="{{ route('admin.aqwa.dashboard') }}" class="{{ request()->routeIs('admin.aqwa.dashboard') ? 'active' : '' }}">
                    <i class="fa-solid fa-gauge-high"></i> Dashboard
                </a>
            @endif

            @if ($can('aqwa.presensi') || $can('aqwa.qr') || $can('aqwa.membership') || $can('aqwa.order'))
                <span class="adm-nav-label">Operasional</span>
            @endif
            @if ($can('aqwa.presensi'))
                <a href="{{ route('admin.aqwa.presensi.index') }}" class="{{ request()->routeIs('admin.aqwa.presensi.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-qrcode"></i> Presensi
                    @if (($navInside ?? 0) > 0)
                        <span class="badge-count">{{ $navInside }}</span>
                    @endif
                </a>
            @endif
            @if ($can('aqwa.qr'))
                <a href="{{ route('admin.aqwa.qr.index') }}" class="{{ request()->routeIs('admin.aqwa.qr.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-camera-retro"></i> QR Lokasi
                </a>
            @endif
            @if ($can('aqwa.membership'))
                <a href="{{ route('admin.aqwa.membership.index') }}" class="{{ request()->routeIs('admin.aqwa.membership.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-id-card"></i> Membership
                </a>
            @endif
            @if ($can('aqwa.order'))
                <a href="{{ route('admin.aqwa.order.index') }}" class="{{ request()->routeIs('admin.aqwa.order.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-receipt"></i> Pesanan
                    @if (($navUnpaidOrder ?? 0) > 0)
                        {{-- Selalu dua angka supaya tidak membingungkan:
                             total belum bayar / perlu tindakan admin. --}}
                        <span class="badge-count" title="{{ $navUnpaidOrder }} belum bayar, {{ $navPendingOrder ?? 0 }} perlu tindakan">
                            {{ $navUnpaidOrder }}<span style="opacity:.65;font-size:9px">/{{ $navPendingOrder ?? 0 }}</span>
                        </span>
                    @endif
                </a>
            @endif

            @if ($can('aqwa.member'))
                <span class="adm-nav-label">Pelanggan</span>
                <a href="{{ route('admin.aqwa.member.index') }}" class="{{ request()->routeIs('admin.aqwa.member.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-users"></i> Member
                </a>
                <a href="{{ route('admin.aqwa.user.index') }}" class="{{ request()->routeIs('admin.aqwa.user.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-address-book"></i> Semua Akun
                    @if (($navPendingPassword ?? 0) > 0)
                        <span class="badge-count">{{ $navPendingPassword }}</span>
                    @endif
                </a>
            @endif
            @if ($can('aqwa.employee'))
                <a href="{{ route('admin.aqwa.employee.index') }}" class="{{ request()->routeIs('admin.aqwa.employee.index') || request()->routeIs('admin.aqwa.employee.recap') ? 'active' : '' }}">
                    <i class="fa-solid fa-id-card"></i> Karyawan &amp; KPK
                    @if (($navPendingEmployee ?? 0) > 0)
                        <span class="badge-count">{{ $navPendingEmployee }}</span>
                    @endif
                </a>
                <a href="{{ route('admin.aqwa.employee.linked') }}" class="{{ request()->routeIs('admin.aqwa.employee.linked') ? 'active' : '' }}">
                    <i class="fa-solid fa-list-check"></i> Akun Terikat NIK
                </a>
            @endif
            @if ($can('aqwa.pt'))
                <a href="{{ route('admin.aqwa.trainer.index') }}" class="{{ request()->routeIs('admin.aqwa.trainer.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-user-tie"></i> Personal Trainer
                </a>
                <a href="{{ route('admin.aqwa.pt.index') }}" class="{{ request()->routeIs('admin.aqwa.pt.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-clipboard-list"></i> Paket PT
                    @if (($navPendingPt ?? 0) > 0)
                        <span class="badge-count">{{ $navPendingPt }}</span>
                    @endif
                </a>
            @endif

            @if ($can('aqwa.plan') || $can('aqwa.voucher'))
                <span class="adm-nav-label">Penjualan</span>
            @endif
            @if ($can('aqwa.plan'))
                <a href="{{ route('admin.aqwa.plan.index') }}" class="{{ request()->routeIs('admin.aqwa.plan.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-tags"></i> Paket &amp; Harga
                </a>
            @endif
            @if ($can('aqwa.voucher'))
                <a href="{{ route('admin.aqwa.voucher.index') }}" class="{{ request()->routeIs('admin.aqwa.voucher.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-ticket"></i> Voucher
                </a>
            @endif

            @if ($can('aqwa.report'))
                <span class="adm-nav-label">Rekap &amp; Laporan</span>
                <a href="{{ route('admin.aqwa.report.index') }}" class="{{ request()->routeIs('admin.aqwa.report.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-chart-line"></i> Laporan
                </a>
                <a href="{{ route('admin.aqwa.recap.index') }}" class="{{ request()->routeIs('admin.aqwa.recap.index') || request()->routeIs('admin.aqwa.recap.export') ? 'active' : '' }}">
                    <i class="fa-solid fa-file-excel"></i> Rekap Penerimaan
                </a>
                <a href="{{ route('admin.aqwa.recap.attendance') }}" class="{{ request()->routeIs('admin.aqwa.recap.attendance*') ? 'active' : '' }}">
                    <i class="fa-solid fa-calendar-check"></i> Rekap Presensi
                </a>
                <a href="{{ route('admin.aqwa.recap.ptAttendance') }}" class="{{ request()->routeIs('admin.aqwa.recap.ptAttendance*') ? 'active' : '' }}">
                    <i class="fa-solid fa-user-tie"></i> Rekap Presensi PT
                </a>
                <a href="{{ route('admin.aqwa.recap.members') }}" class="{{ request()->routeIs('admin.aqwa.recap.members*') ? 'active' : '' }}">
                    <i class="fa-solid fa-users"></i> Rekap Member
                </a>
                <a href="{{ route('admin.aqwa.recap.kpk') }}" class="{{ request()->routeIs('admin.aqwa.recap.kpk*') ? 'active' : '' }}">
                    <i class="fa-solid fa-money-bill-transfer"></i> Rekap KPK
                </a>
                <a href="{{ route('admin.aqwa.recap.vouchers') }}" class="{{ request()->routeIs('admin.aqwa.recap.vouchers*') ? 'active' : '' }}">
                    <i class="fa-solid fa-ticket"></i> Rekap Voucher
                </a>
                <a href="{{ route('admin.aqwa.recap.referrals') }}" class="{{ request()->routeIs('admin.aqwa.recap.referrals*') ? 'active' : '' }}">
                    <i class="fa-solid fa-user-group"></i> Rekap Referral
                </a>
                <a href="{{ route('admin.aqwa.recap.revenue') }}" class="{{ request()->routeIs('admin.aqwa.recap.revenue*') ? 'active' : '' }}">
                    <i class="fa-solid fa-coins"></i> Rekap Pendapatan
                </a>
                <a href="{{ route('admin.aqwa.recap.expiring') }}" class="{{ request()->routeIs('admin.aqwa.recap.expiring*') ? 'active' : '' }}">
                    <i class="fa-solid fa-hourglass-end"></i> Rekap Kadaluwarsa
                </a>
            @endif

            @if ($can('aqwa.content'))
                <span class="adm-nav-label">Konten</span>
                <a href="{{ route('admin.aqwa.content.facility') }}" class="{{ request()->routeIs('admin.aqwa.content.facility*') ? 'active' : '' }}">
                    <i class="fa-solid fa-dumbbell"></i> Fasilitas
                </a>
                <a href="{{ route('admin.aqwa.content.faq') }}" class="{{ request()->routeIs('admin.aqwa.content.faq*') ? 'active' : '' }}">
                    <i class="fa-solid fa-circle-question"></i> FAQ
                </a>
                <a href="{{ route('admin.aqwa.content.hero') }}" class="{{ request()->routeIs('admin.aqwa.content.hero*') ? 'active' : '' }}">
                    <i class="fa-solid fa-images"></i> Hero &amp; Banner
                </a>
                <a href="{{ route('admin.aqwa.content.program') }}" class="{{ request()->routeIs('admin.aqwa.content.program*') ? 'active' : '' }}">
                    <i class="fa-solid fa-list-check"></i> Program
                </a>
                <a href="{{ route('admin.aqwa.content.hours') }}" class="{{ request()->routeIs('admin.aqwa.content.hours*') ? 'active' : '' }}">
                    <i class="fa-solid fa-clock"></i> Jam Operasional
                </a>
                <a href="{{ route('admin.aqwa.closure.index') }}" class="{{ request()->routeIs('admin.aqwa.closure.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-calendar-xmark"></i> Penutupan Gym
                </a>
                <a href="{{ route('admin.aqwa.content.payment') }}" class="{{ request()->routeIs('admin.aqwa.content.payment*') ? 'active' : '' }}">
                    <i class="fa-solid fa-credit-card"></i> Metode Bayar
                </a>
            @endif

            @if ($can('aqwa.referral') || $can('aqwa.telegram'))
                <span class="adm-nav-label">Pengaturan</span>
            @endif            @if ($can('aqwa.referral'))
                <a href="{{ route('admin.aqwa.referral.index') }}" class="{{ request()->routeIs('admin.aqwa.referral.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-user-group"></i> Referral &amp; Voucher
                </a>
            @endif
            @if ($can('aqwa.telegram'))
                <a href="{{ route('admin.aqwa.telegram.index') }}" class="{{ request()->routeIs('admin.aqwa.telegram.*') ? 'active' : '' }}">
                    <i class="fa-brands fa-telegram"></i> Notifikasi Telegram
                </a>
                <a href="{{ route('admin.aqwa.email.index') }}" class="{{ request()->routeIs('admin.aqwa.email.*') ? 'active' : '' }}">
                    <i class="fa-solid fa-envelope"></i> Log Email
                    @if (($navFailedEmail ?? 0) > 0)
                        <span class="badge-count">{{ $navFailedEmail }}</span>
                    @endif
                </a>
            @endif
        </nav>

        <div class="adm-sidebar-foot">
            <div>AQWA Gym &amp; Fitness Center</div>
            <div>Admin Console</div>
        </div>
    </aside>

    <div class="adm-main">
        <header class="adm-topbar">
            <button type="button" class="adm-burger" id="admBurger" aria-label="Buka menu">
                <i class="fa-solid fa-bars"></i>
            </button>

            <div>
                <div class="crumb">@yield('crumb', 'AQWA')</div>
                <h1>@yield('heading', 'Dashboard')</h1>
            </div>

            <div class="adm-topbar-actions">
                <a class="adm-btn adm-btn-ghost adm-btn-sm aq-switch" href="{{ route('admin.dashboard') }}">
                    <i class="fa-solid fa-right-left"></i> <span>Admin Sportainment</span>
                </a>

                <a class="adm-btn adm-btn-ghost adm-btn-sm" href="{{ config('aqwa.public_url', 'https://aqwa.sportainmentrabbani.id') }}" target="_blank" rel="noopener">
                    <i class="fa-solid fa-arrow-up-right-from-square"></i> <span>Lihat Situs</span>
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
