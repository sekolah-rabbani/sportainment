@extends('admin.layouts.app')

@section('title', 'Booking Manual')
@section('crumb', 'Booking')
@section('heading', 'Booking Manual')

@section('content')

<div class="adm-page-head">
    <div>
        <h2>Buat <em>Booking Manual</em></h2>
        <p>Untuk acara internal, kerja sama sekolah, atau tamu walk-in. Slot langsung terkunci setelah disimpan.</p>
    </div>
    <div class="adm-page-actions">
        <a class="adm-btn adm-btn-ghost" href="{{ route('admin.booking.index') }}">
            <i class="fa-solid fa-arrow-left"></i> Kembali
        </a>
    </div>
</div>

<form method="POST" action="{{ route('admin.booking.store') }}">
    @csrf

    <div class="adm-card">
        <div class="adm-card-head"><h3>Data Penyewa</h3></div>

        <div class="adm-form-grid">
            <div class="adm-field">
                <label for="nama_penyewa">Nama penyewa / instansi</label>
                <input type="text" id="nama_penyewa" name="nama_penyewa" value="{{ old('nama_penyewa') }}" required>
            </div>
            <div class="adm-field">
                <label for="no_hp">No HP / WhatsApp</label>
                <input type="text" id="no_hp" name="no_hp" value="{{ old('no_hp') }}" placeholder="08xxxxxxxxxx">
            </div>
            <div class="adm-field">
                <label for="asal_instansi">Asal instansi</label>
                <input type="text" id="asal_instansi" name="asal_instansi" value="{{ old('asal_instansi') }}">
            </div>
            <div class="adm-field">
                <label for="sumber">Sumber booking</label>
                <select id="sumber" name="sumber" required>
                    <option value="internal" @selected(old('sumber') === 'internal')>Acara internal</option>
                    <option value="sekolah" @selected(old('sumber') === 'sekolah')>Kerja sama sekolah</option>
                    <option value="walkin" @selected(old('sumber') === 'walkin')>Walk-in</option>
                    <option value="online" @selected(old('sumber') === 'online')>Online</option>
                </select>
            </div>
        </div>
    </div>

    <div class="adm-card">
        <div class="adm-card-head"><h3>Slot</h3></div>

        <div class="adm-form-grid">
            <div class="adm-field">
                <label for="tanggal">Tanggal</label>
                <input type="date" id="tanggal" name="tanggal" value="{{ old('tanggal', now('Asia/Jakarta')->toDateString()) }}" required>
            </div>
            <div class="adm-field">
                <label>Harga otomatis</label>
                <div class="help" style="padding-top:10px">
                    Weekday / weekend dan sesi 1–9 / 10–17 dihitung otomatis dari master lapangan.
                </div>
            </div>
        </div>

        <div class="adm-form-grid" style="margin-top:16px">
            <div class="adm-field">
                <label>Lapangan</label>
                <div style="max-height:220px;overflow:auto;border:1px solid var(--line);border-radius:10px;padding:10px;background:rgba(255,255,255,.6)">
                    @foreach ($lapangan as $lap)
                        <label class="adm-check" style="border:0;background:transparent;padding:5px 0">
                            <input type="checkbox" name="lapangan[]" value="{{ $lap->id }}"
                                   @checked(in_array($lap->id, old('lapangan', [])))>
                            {{ $lap->nama }}
                            @if ((int) $lap->status !== 1)
                                <span class="adm-badge adm-badge-muted">Nonaktif</span>
                            @endif
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="adm-field">
                <label>Sesi</label>
                <div style="max-height:220px;overflow:auto;border:1px solid var(--line);border-radius:10px;padding:10px;background:rgba(255,255,255,.6)">
                    @foreach ($sesi as $s)
                        <label class="adm-check" style="border:0;background:transparent;padding:5px 0">
                            <input type="checkbox" name="sesi[]" value="{{ $s->id }}"
                                   @checked(in_array($s->id, old('sesi', [])))>
                            Sesi {{ $s->sesi }} — {{ substr((string) $s->jam_mulai, 0, 5) }}–{{ substr((string) $s->jam_selesai, 0, 5) }}
                        </label>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="adm-field" style="margin-top:16px">
            <label for="catatan_admin">Catatan</label>
            <textarea id="catatan_admin" name="catatan_admin" placeholder="Contoh: ekskul futsal SMP QLP, 2 lapangan 3 sesi.">{{ old('catatan_admin') }}</textarea>
        </div>

        <div class="adm-form-actions">
            <button class="adm-btn adm-btn-lime" type="submit">
                <i class="fa-solid fa-check"></i> Simpan &amp; Kunci Slot
            </button>
            <a class="adm-btn adm-btn-ghost" href="{{ route('admin.booking.index') }}">Batal</a>
        </div>
    </div>
</form>

@endsection
