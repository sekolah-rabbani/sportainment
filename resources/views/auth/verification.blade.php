@extends('layouts.app')

@section('title', 'Verifikasi No HP — Sportainment Rabbani')
@section('meta_description', 'Masukkan kode verifikasi yang dikirim via WhatsApp untuk mengaktifkan akun Sportainment Rabbani.')

@section('content')

<div class="auth-wrap">
    <div class="auth-card">
        <p class="eyebrow dark"><i></i> ONE MORE STEP</p>
        <h1>VERIFIKASI<br><em>NOMOR HP.</em></h1>
        <p>Masukkan kode yang sudah kami kirimkan lewat WhatsApp untuk mengaktifkan akunmu.</p>

        <form action="{{ route('verify.post') }}" method="POST">
            @csrf

            <div class="field">
                <label for="verification_code">KODE VERIFIKASI</label>
                <input type="text" id="verification_code" name="verification_code"
                       inputmode="numeric" autocomplete="one-time-code" required autofocus>
            </div>

            <button type="submit" class="btn btn-dark btn-block">
                KIRIM KODE <span aria-hidden="true">↗</span>
            </button>
        </form>

        <div class="auth-alt">
            Belum menerima kode? Hubungi tim kami via WhatsApp.
        </div>
    </div>
</div>

@endsection
