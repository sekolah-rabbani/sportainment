@extends('layouts.app')

@section('title', 'Atur Ulang Password — Sportainment Rabbani')
@section('meta_description', 'Buat password baru untuk akun Sportainment Rabbani Anda.')

@section('content')

<section class="page-hero">
    <p class="eyebrow"><i></i> ACCOUNT RECOVERY</p>
    <h1>PASSWORD<br><em>BARU.</em></h1>
    <p>Buat password baru. Minimal 8 karakter. Setelah tersimpan, kamu bisa langsung masuk.</p>
</section>

<section class="detail-section">
    <div class="auth-narrow">
        <div class="detail-main">
            @if (session('error'))
                <div class="alert alert-danger" style="margin:0">{{ session('error') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger" style="margin:0">{{ $errors->first() }}</div>
            @endif

            <div class="panel">
                <h2 class="panel-title">Password baru</h2>

                <form method="POST" action="{{ route('password.update') }}">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">

                    <div class="field">
                        <label for="email">EMAIL</label>
                        <input type="email" id="email" name="email" value="{{ old('email', $email) }}"
                               autocomplete="email" readonly required>
                    </div>

                    <div class="field">
                        <label for="password">PASSWORD BARU</label>
                        <input type="password" id="password" name="password"
                               autocomplete="new-password" minlength="8" required autofocus>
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
                    Tautan sudah kedaluwarsa?
                    <a href="{{ route('password.request') }}" style="color:var(--violet);font-weight:700">Minta tautan baru</a>.
                </p>
            </div>
        </div>
    </div>
</section>

@endsection
