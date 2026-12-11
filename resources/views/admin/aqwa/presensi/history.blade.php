@extends('admin.aqwa.layouts.app')

@section('title', 'Riwayat Presensi — ' . $user->name)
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
          </tr>
        </thead>
        <tbody>
          @foreach ($riwayat as $row)
            <tr>
              <td class="strong">{{ $row->date->translatedFormat('d M Y') }}</td>
              <td class="num">{{ $row->checked_in_at?->format('H:i') ?? '—' }}</td>
              <td class="num">{{ $row->checked_out_at?->format('H:i') ?? '—' }}</td>
              <td class="num">{{ $row->duration ?? '—' }}</td>
              <td><span class="aq-badge aq-badge-muted">{{ $row->source_label }}</span></td>
              <td>{{ $row->checked_in_by ?? '—' }}</td>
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

@endsection
