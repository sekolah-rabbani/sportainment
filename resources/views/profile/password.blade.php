@extends('layouts.app')

@section('title', 'Ganti Password — Sportainment Rabbani')
@section('meta_description', 'Ubah password akun Sportainment Rabbani Anda.')

@section('content')

<section class="page-hero">
    <p class="eyebrow"><i></i> YOUR ACCOUNT</p>
    <h1>GANTI<br><em>PASSWORD.</em></h1>
    <p>Perbarui password akun kamu. Minimal 8 karakter dan jangan dipakai di tempat lain.</p>
</section>

<section class="detail-section">
    <div class="account-layout">
        @include('partials.account-nav')

        <div class="detail-main">
            @if (session('success'))
                <div class="alert alert-success" style="margin:0 0 16px">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="alert alert-danger" style="margin:0 0 16px">{{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger" style="margin:0 0 16px">{{ $errors->first() }}</div>
            @endif

            <div class="panel">
                <h2 class="panel-title">Password baru</h2>

                <form method="POST" action="{{ route('password.change.update') }}">
                    @csrf
                    @method('PUT')

                    <div class="field">
                        <label for="current_password">PASSWORD SAAT INI</label>
                        <input type="password" id="current_password" name="current_password"
                               autocomplete="current-password" required autofocus>
                    </div>

                    <div class="field">
                        <label for="password">PASSWORD BARU</label>
                        <input type="password" id="password" name="password"
                               autocomplete="new-password" minlength="8" required>
                        <small style="display:block;margin-top:6px;font-size:11px;color:var(--muted)">
                            Minimal 8 karakter.
                        </small>
                    </div>

                    <div class="field">
                        <label for="password_confirmation">ULANGI PASSWORD BARU</label>
                        <input type="password" id="password_confirmation" name="password_confirmation"
                               autocomplete="new-password" minlength="8" required>
                    </div>

                    <button type="submit" class="btn btn-dark btn-block">
                        SIMPAN PASSWORD <span aria-hidden="true">&nearr;</span>
                    </button>
                </form>

                <p style="margin:16px 0 0;font-size:12px;line-height:1.6;color:var(--muted)">
                    Lupa password saat ini?
                    <a href="{{ route('password.request') }}" style="color:var(--violet);font-weight:700">Atur ulang lewat email</a>.
                </p>
            </div>
        </div>
    </div>
</section>

@endsection
