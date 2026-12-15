@extends('layouts.app')

@section('title', 'Lupa Password — Sportainment Rabbani')
@section('meta_description', 'Atur ulang password akun Sportainment Rabbani lewat email.')

@section('content')

<section class="page-hero">
    <p class="eyebrow"><i></i> ACCOUNT RECOVERY</p>
    <h1>LUPA<br><em>PASSWORD?</em></h1>
    <p>Masukkan email yang kamu pakai saat mendaftar. Kami akan mengirim tautan untuk membuat password baru.</p>
</section>

<section class="detail-section">
    <div class="auth-narrow">
        <div class="detail-main">
            @if (session('status'))
                <div class="alert alert-success" style="margin:0">{{ session('status') }}</div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger" style="margin:0">{{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger" style="margin:0">{{ $errors->first() }}</div>
            @endif

            <div class="panel">
                <h2 class="panel-title">Kirim tautan reset</h2>

                <form method="POST" action="{{ route('password.email') }}">
                    @csrf

                    <div class="field">
                        <label for="email">EMAIL</label>
                        <input type="email" id="email" name="email" value="{{ old('email') }}"
                               placeholder="nama@email.com" autocomplete="email" required autofocus>
                    </div>

                    <button type="submit" class="btn btn-dark btn-block">
                        KIRIM TAUTAN <span aria-hidden="true">&nearr;</span>
                    </button>
                </form>

                <p style="margin:16px 0 0;font-size:12px;line-height:1.6;color:var(--muted)">
                    Sudah ingat password?
                    <a href="{{ route('login') }}" style="color:var(--violet);font-weight:700">Masuk di sini</a>.
                </p>
            </div>
        </div>
    </div>
</section>

@endsection
