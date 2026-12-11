@extends('admin.aqwa.layouts.app')

@section('title', 'QR Lokasi Gym')
@section('crumb', 'Operasional')
@section('heading', 'QR Lokasi Gym')

@section('content')

@php
  $qrSvg = \SimpleSoftwareIO\QrCode\Facades\QrCode::format('svg')
      ->size(520)
      ->margin(1)
      ->errorCorrection('H')
      ->generate($code);
@endphp

<div style="display:grid;grid-template-columns:minmax(0,1.4fr) minmax(0,1fr);gap:16px;align-items:start" class="aq-detail-grid">

  <div>
    <div class="adm-card">
      <div class="adm-card-head">
        <h3>Poster QR</h3>
        <button class="adm-btn adm-btn-ghost adm-btn-sm" type="button" onclick="window.print()">
          <i class="fa-solid fa-print"></i> Cetak
        </button>
      </div>

      <div class="aq-poster" id="aqPoster">
        <p class="aq-poster-brand">AQWA GYM &amp; FITNESS CENTER</p>
        <h3 class="aq-poster-title">Scan untuk Check-in / Check-out</h3>

        <div class="aq-poster-box">{!! $qrSvg !!}</div>

        <p class="aq-poster-code">{{ $code }}</p>

        <ol class="aq-poster-steps">
          <li>Buka halaman <strong>Presensi</strong> di akun AQWA kamu.</li>
          <li>Tekan <strong>Scan QR lokasi</strong>, lalu arahkan kamera ke QR ini.</li>
          <li>Sistem otomatis mencatat check-in kalau belum masuk, atau check-out kalau sedang di dalam.</li>
        </ol>

        <p class="aq-poster-note">
          Kamera tidak bisa dipakai? Ketik kode <strong>{{ $code }}</strong> secara manual di halaman presensi.
        </p>
      </div>
    </div>
  </div>

  <div>
    {{-- UBAH KODE --}}
    <div class="adm-card" style="margin-bottom:16px">
      <div class="adm-card-head"><h3>Kode QR</h3></div>

      <form method="POST" action="{{ route('admin.aqwa.qr.update') }}"
            data-confirm="Ubah kode QR? Poster lama tidak akan berlaku lagi.">
        @csrf
        @method('PUT')

        <div style="display:flex;flex-direction:column;gap:12px">
          <div>
            <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">
              Kode aktif
            </label>
            <input type="text" name="code" value="{{ $code }}" required
                   pattern="[A-Za-z0-9\-_]+"
                   style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px;font-family:monospace;letter-spacing:.06em">
            <p style="font-size:11px;color:var(--muted);margin-top:5px">
              Huruf, angka, strip, dan garis bawah. Disimpan di tabel <code>aq_settings</code>.
            </p>
          </div>

          <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm" style="justify-content:center">
            <i class="fa-solid fa-floppy-disk"></i> Simpan kode
          </button>
        </div>
      </form>

      <form method="POST" action="{{ route('admin.aqwa.qr.regenerate') }}" style="margin-top:10px"
            data-confirm="Buat kode acak baru? Poster lama tidak akan berlaku lagi.">
        @csrf
        <button type="submit" class="adm-btn adm-btn-ghost adm-btn-sm" style="width:100%;justify-content:center">
          <i class="fa-solid fa-shuffle"></i> Buat kode acak
        </button>
      </form>

      @if ($updatedAt)
        <p style="font-size:11px;color:var(--muted);margin-top:10px">
          Terakhir diubah: {{ \Carbon\Carbon::parse($updatedAt)->translatedFormat('d F Y H:i') }}
        </p>
      @endif
    </div>

    {{-- CATATAN --}}
    <div class="adm-card">
      <div class="adm-card-head"><h3>Catatan</h3></div>
      <ul style="display:flex;flex-direction:column;gap:8px;font-size:12.5px;line-height:1.6;color:var(--body)">
        <li>&bull; QR ini statis — tidak kedaluwarsa, jadi cukup dicetak sekali.</li>
        <li>&bull; Tempel di pintu masuk gym, area loker, atau dekat meja resepsionis.</li>
        <li>&bull; Member memindai dari halaman <strong>Presensi</strong> di aplikasi AQWA.</li>
        <li>&bull; Kalau kode diubah, cetak ulang poster dan ganti yang lama.</li>
        <li>&bull; Member tetap harus punya membership aktif atau tiket visit hari ini.</li>
        <li>&bull; Jadwal ganjil/genap tetap berlaku saat check-in.</li>
      </ul>
    </div>
  </div>
</div>

@endsection

@push('styles')
<style>
  .aq-poster {
    padding: 34px 28px;
    border-radius: var(--radius);
    background: linear-gradient(160deg, #111030, #1b1a4a 60%, #26235f);
    color: #fff;
    text-align: center;
  }
  .aq-poster-brand {
    font-size: 11px; font-weight: 800; letter-spacing: .22em;
    text-transform: uppercase; color: var(--aq-yellow);
  }
  .aq-poster-title {
    margin: 10px 0 22px;
    font-size: clamp(17px, 2.4vw, 24px);
    font-weight: 800; letter-spacing: -.02em;
  }
  .aq-poster-box {
    display: inline-block;
    padding: 18px;
    border-radius: 18px;
    background: #fff;
    line-height: 0;
  }
  .aq-poster-box svg { width: clamp(180px, 42vw, 300px); height: auto; display: block; }
  .aq-poster-code {
    margin-top: 16px;
    font-size: 15px; font-weight: 800; letter-spacing: .16em;
    color: var(--aq-yellow); font-variant-numeric: tabular-nums;
  }
  .aq-poster-steps {
    margin: 24px auto 0;
    max-width: 420px;
    text-align: left;
    display: flex; flex-direction: column; gap: 9px;
    font-size: 12.5px; line-height: 1.6;
    color: rgba(255, 255, 255, .82);
    padding-left: 18px;
    list-style: decimal;
  }
  .aq-poster-steps strong { color: #fff; }
  .aq-poster-note {
    margin-top: 20px;
    font-size: 11.5px;
    color: rgba(255, 255, 255, .6);
  }
  .aq-poster-note strong { color: var(--aq-yellow); }

  @media print {
    .adm-sidebar, .adm-topbar, .adm-sidebar-backdrop,
    .adm-card-head button, .adm-card-head a { display: none !important; }
    .adm-main, .adm-content { padding: 0 !important; margin: 0 !important; }
    .aq-detail-grid { display: block !important; }
    .adm-card { border: 0 !important; box-shadow: none !important; }
    .aq-detail-grid > div:last-child { display: none !important; }
    .aq-poster { border-radius: 0; }
  }
</style>
@endpush
