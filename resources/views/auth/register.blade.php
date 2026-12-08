@extends('layouts.app')

@section('title', 'Daftar — Sportainment Rabbani')
@section('meta_description', 'Buat akun Sportainment Rabbani untuk memesan lapangan dan melihat jadwal fasilitas.')

@section('content')

<div class="auth-wrap">
    <div class="auth-card">
        <p class="eyebrow dark"><i></i> JOIN THE PLAY</p>
        <h1>BUAT<br><em>AKUNMU.</em></h1>
        <p>Satu akun untuk semua aktivitas di Sportainment Rabbani Arena.</p>

        <form action="{{ route('register') }}" method="POST">
            @csrf

            <div class="field">
                <label for="name">NAMA LENGKAP</label>
                <input type="text" id="name" name="name" value="{{ old('name') }}"
                       autocomplete="name" required autofocus>
            </div>

            <div class="field">
                <label for="no_hp">NO. HP / WHATSAPP</label>
                <input type="text" id="no_hp" name="no_hp" value="{{ old('no_hp') }}"
                       inputmode="numeric" autocomplete="tel" required>
            </div>

            <div class="field">
                <label for="email">EMAIL</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}"
                       autocomplete="email" required>
            </div>

            <div class="field">
                <label for="password">PASSWORD</label>
                <input type="password" id="password" name="password"
                       autocomplete="new-password" required>
            </div>

            <button type="submit" class="btn btn-dark btn-block">
                BUAT AKUN <span aria-hidden="true">↗</span>
            </button>
        </form>

        <div class="auth-alt">
            Sudah punya akun? <a href="{{ route('login') }}">Masuk di sini</a>
        </div>
    </div>
</div>

@endsection
