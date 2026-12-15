{{--
    Partial navigasi akun. Dipakai di halaman profile, edit profile, dan order.
--}}
<nav class="account-nav" aria-label="Navigasi akun">
    <a href="{{ route('profile') }}" class="{{ request()->routeIs('profile') ? 'active' : '' }}">Profil Saya</a>
    <a href="{{ route('order.index') }}" class="{{ request()->routeIs('order.*') ? 'active' : '' }}">Pesanan Saya</a>
    <a href="{{ route('password.change') }}" class="{{ request()->routeIs('password.change*') ? 'active' : '' }}">Ganti Password</a>
    <a href="{{ route('home') }}">Kembali ke Beranda</a>
    <form action="{{ route('logout') }}" method="POST">
        @csrf
        <button type="submit">Keluar</button>
    </form>
</nav>
