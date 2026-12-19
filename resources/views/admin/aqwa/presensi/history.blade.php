@extends('admin.aqwa.layouts.app')

@section('title', 'Riwayat Presensi - ' . $user->name)
@section('crumb', 'Presensi')
@section('heading', 'Riwayat Presensi')

@section('content')

<div class="adm-card" style="margin-bottom:16px">
  <div class="adm-card-head">
    <h3>{{ $user->name }}</h3>
    <a class="adm-btn adm-btn-ghost adm-btn-sm" href="{{ route('admin.aqwa.presensi.index', ['q' => $user->id]) }}">
      <i class="fa-solid fa-arrow-left"></i> Kembali
    </a>
  </div>

  <div class="aq-member-rows" style="margin-top:0">
    <div class="aq-member-row" style="border-color:var(--line)">
      <span style="color:var(--muted)">Kategori</span>
      <strong>{{ $user->gender_label }}</strong>
    </div>
    <div class="aq-member-row" style="border-color:var(--line)">
      <span style="color:var(--muted)">Email</span>
      <strong>{{ $user->email }}</strong>
    </div>
    @if ($user->phone)
      <div class="aq-member-row" style="border-color:var(--line)">
        <span style="color:var(--muted)">Nomor HP</span>
        <strong>{{ $user->phone }}</strong>
      </div>
    @endif
  </div>
</div>

@if (session('success'))
  <div class="adm-alert adm-alert-success" style="margin-bottom:16px">{{ session('success') }}</div>
@endif
@if (session('error'))
  <div class="adm-alert adm-alert-danger" style="margin-bottom:16px">{{ session('error') }}</div>
@endif

<div class="adm-card">
  <div class="adm-card-head">
    <h3>Riwayat {{ $bulan->locale('id')->translatedFormat('F Y') }}</h3>
    <form method="GET" action="{{ route('admin.aqwa.presensi.history', $user->id) }}" style="display:flex;gap:6px">
      <input type="month" name="bulan" value="{{ $bulan->format('Y-m') }}"
             style="height:34px;padding:0 10px;border:1px solid var(--line-strong);border-radius:9px;font-size:12px">
      <button class="adm-btn adm-btn-ghost adm-btn-sm" type="submit">Tampilkan</button>
    </form>
  </div>

  @if ($riwayat->count())
    <div class="aq-table-wrap">
      <table class="aq-table">
        <thead>
          <tr>
            <th>Tanggal</th>
            <th>Check-in</th>
            <th>Check-out</th>
            <th>Durasi</th>
            <th>Sumber</th>
            <th>Dicatat oleh</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($riwayat as $row)
            @php
              $minutes = null;
              if ($row->checked_in_at && $row->checked_out_at) {
                  $minutes = (int) $row->checked_in_at->diffInMinutes($row->checked_out_at);
              }
              $isZero = $minutes !== null && $minutes === 0;
            @endphp
            <tr>
              <td class="strong">{{ $row->date->translatedFormat('d M Y') }}</td>
              <td class="num">{{ $row->checked_in_at?->format('H:i') ?? '-' }}</td>
              <td class="num">{{ $row->checked_out_at?->format('H:i') ?? '-' }}</td>
              <td class="num">
                {{ $row->duration ?? '-' }}
                @if ($isZero)
                  <span class="aq-badge aq-badge-warn" style="margin-left:4px"
                        title="Kemungkinan scan QR ganda">0 menit</span>
                @endif
              </td>
              <td><span class="aq-badge aq-badge-muted">{{ $row->source_label }}</span></td>
              <td>{{ $row->checked_in_by ?? '-' }}</td>
              <td style="white-space:nowrap">
                <button class="adm-btn adm-btn-ghost adm-btn-sm" type="button"
                        data-modal-open="modalAtt{{ $row->id }}">Perbaiki</button>
                <form method="POST" action="{{ route('admin.aqwa.presensi.attendance.destroy', $row->id) }}"
                      style="display:inline"
                      data-confirm="Hapus baris presensi ini? Tindakan ini tidak bisa dibatalkan.">
                  @csrf
                  @method('DELETE')
                  @if (! $isZero)
                    <input type="hidden" name="force" value="1">
                  @endif
                  <button class="adm-btn adm-btn-ghost adm-btn-sm" type="submit" style="color:var(--danger)">Hapus</button>
                </form>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @else
    <div class="aq-empty">
      <i class="fa-solid fa-calendar-xmark"></i>
      <h4>Belum ada presensi</h4>
      <p>Tidak ada catatan kehadiran pada bulan ini.</p>
    </div>
  @endif
</div>

{{-- MODAL PERBAIKI --}}
@foreach ($riwayat as $row)
  <div class="adm-modal" id="modalAtt{{ $row->id }}">
    <div class="adm-modal-backdrop" data-modal-close></div>
    <div class="adm-modal-panel">
      <button class="adm-modal-close" type="button" data-modal-close>&times;</button>
      <h3>Perbaiki presensi</h3>

      <p style="margin:0 0 14px;font-size:12.5px;line-height:1.6;color:var(--muted)">
        {{ $row->date->translatedFormat('d M Y') }} &middot; {{ $row->source_label }}
      </p>

      <form method="POST" action="{{ route('admin.aqwa.presensi.attendance.update', $row->id) }}">
        @csrf
        @method('PUT')

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
          <div>
            <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Jam masuk</label>
            <input type="time" name="checked_in_at" value="{{ $row->checked_in_at?->format('H:i') }}"
                   style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
          </div>
          <div>
            <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Jam keluar</label>
            <input type="time" name="checked_out_at" value="{{ $row->checked_out_at?->format('H:i') }}"
                   style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
          </div>
        </div>

        <div style="margin-top:12px">
          <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Catatan (opsional)</label>
          <input type="text" name="note" value="{{ $row->note }}" placeholder="Mis. koreksi scan ganda"
                 style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
        </div>

        <p style="margin:10px 0 0;font-size:11.5px;line-height:1.6;color:var(--muted)">
          Kosongkan jam keluar kalau member masih di dalam gym.
        </p>

        <div style="margin-top:16px;display:flex;gap:8px">
          <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm">
            <i class="fa-solid fa-floppy-disk"></i> Simpan
          </button>
          <button type="button" class="adm-btn adm-btn-ghost adm-btn-sm" data-modal-close>Batal</button>
        </div>
      </form>
    </div>
  </div>
@endforeach

@endsection