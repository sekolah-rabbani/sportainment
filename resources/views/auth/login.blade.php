@extends('layouts.app')

@section('title', 'Masuk — Sportainment Rabbani')
@section('meta_description', 'Masuk ke akun Sportainment Rabbani untuk memesan lapangan dan melihat riwayat booking.')

@section('content')

<div class="auth-wrap">
    <div class="auth-card">
        <p class="eyebrow dark"><i></i> WELCOME BACK</p>
        <h1>MASUK<br><em>DAN MAIN.</em></h1>
        <p>Masuk untuk memesan lapangan, melihat jadwal, dan memantau pesananmu.</p>

        <form action="{{ route('login') }}" method="POST">
            @csrf

            <div class="field">
                <label for="email">EMAIL</label>
                <input type="email" id="email" name="email" value="{{ old('email') }}"
                       autocomplete="email" required autofocus>
            </div>

            <div class="field">
                <label for="password">PASSWORD</label>
                <input type="password" id="password" name="password"
                       autocomplete="current-password" required>
            </div>

            <button type="submit" class="btn btn-dark btn-block">
                MASUK <span aria-hidden="true">↗</span>
            </button>
        </form>

        <div class="auth-divider">ATAU</div>

        <a href="{{ route('auth.google') }}" class="btn btn-outline btn-block">
            MASUK DENGAN GOOGLE <span aria-hidden="true">↗</span>
        </a>

        <div class="auth-alt">
            Belum punya akun? <a href="{{ route('register') }}">Daftar sekarang</a>
        </div>
    </div>
</div>

@endsection
