<header class="site-header">
    <a class="brand" href="{{ route('home') }}" aria-label="Sportainment Rabbani — Beranda">
        <img class="brand-logo"
             src="{{ asset('assets/img/logo-sportainment.png') }}"
             alt="Sportainment Rabbani"
             width="583" height="197">
    </a>

    <button class="menu-toggle" id="menuToggle" aria-label="Buka navigasi" aria-expanded="false" aria-controls="mainNav">
        <i class="fa-solid fa-bars" aria-hidden="true"></i>
    </button>

    <nav class="main-nav" id="mainNav" aria-label="Navigasi utama">
        <a href="{{ route('home') }}#activities">Aktivitas</a>
        <a href="{{ route('jadwal') }}">Jadwal</a>
        <a href="{{ route('home') }}#facilities">Fasilitas</a>
        <a href="{{ route('home') }}#aqwa">AQWA Gym</a>
        <a href="{{ route('home') }}#about">Tentang</a>
        <a href="{{ route('home') }}#location">Lokasi</a>

        @auth
            <div class="nav-user">
                <button type="button" class="nav-user-btn" id="userMenuToggle" aria-expanded="false" aria-controls="userMenu">
                    <i class="fa-solid fa-user" aria-hidden="true"></i>
                    <span>{{ Str::limit(auth()->user()->name, 14) }}</span>
                    <b aria-hidden="true">▾</b>
                </button>
                <div class="nav-user-menu" id="userMenu">
                    <a href="{{ route('profile') }}">Profil Saya</a>
                    <a href="{{ route('order.index') }}">Pesanan Saya</a>
                    <a href="{{ route('password.change') }}">Ganti Password</a>

                    @if ((int) auth()->user()->is_admin === 1)
                        <hr>
                        <a href="{{ route('admin.dashboard') }}" class="nav-user-admin">
                            <i class="fa-solid fa-gauge-high" aria-hidden="true"></i>
                            Dashboard Admin
                        </a>
                    @endif

                    <hr>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit">Keluar</button>
                    </form>
                </div>
            </div>
        @else
            <a class="nav-book" href="{{ route('login') }}">
                LOGIN <b aria-hidden="true">↗</b>
            </a>
        @endauth
    </nav>
</header>

@push('scripts')
<script>
(function () {
    var toggle = document.getElementById('menuToggle');
    var nav = document.getElementById('mainNav');
    if (toggle && nav) {
        toggle.addEventListener('click', function () {
            var open = nav.classList.toggle('open');
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
    }

    var userToggle = document.getElementById('userMenuToggle');
    var userMenu = document.getElementById('userMenu');
    if (userToggle && userMenu) {
        userToggle.addEventListener('click', function (e) {
            e.stopPropagation();
            var open = userMenu.classList.toggle('open');
            userToggle.setAttribute('aria-expanded', open ? 'true' : 'false');
        });
        document.addEventListener('click', function () {
            userMenu.classList.remove('open');
            userToggle.setAttribute('aria-expanded', 'false');
        });
    }
})();
</script>
@endpush
