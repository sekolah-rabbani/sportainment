@extends('admin.aqwa.layouts.app')

@section('title', 'Rekap Presensi Sesi PT')
@section('crumb', 'Rekap & Laporan')
@section('heading', 'Rekap Presensi Sesi PT')

@section('content')

<div class="adm-card" style="margin-bottom:16px">
  <div class="adm-card-head">
    <h3>Filter periode</h3>
    <a href="{{ route('admin.aqwa.recap.ptAttendance.export', ['dari' => $from->toDateString(), 'sampai' => $to->toDateString()]) }}"
       class="adm-btn adm-btn-primary adm-btn-sm">
      <i class="fa-solid fa-file-excel"></i> Unduh Excel
    </a>
  </div>

  <form method="GET" action="{{ route('admin.aqwa.recap.ptAttendance') }}" style="display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end">
    <div>
      <label style="display:block;font-size:10.5px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:4px">Dari</label>
      <input type="date" name="dari" value="{{ $from->toDateString() }}"
             style="padding:9px 11px;border:1px solid var(--line-strong);border-radius:9px;background:#fff;font-size:13px">
    </div>
    <div>
      <label style="display:block;font-size:10.5px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:4px">Sampai</label>
      <input type="date" name="sampai" value="{{ $to->toDateString() }}"
             style="padding:9px 11px;border:1px solid var(--line-strong);border-radius:9px;background:#fff;font-size:13px">
    </div>
    <button type="submit" class="adm-btn adm-btn-ghost adm-btn-sm">Tampilkan</button>
    <a href="{{ route('admin.aqwa.recap.ptAttendance') }}" class="adm-btn adm-btn-ghost adm-btn-sm">Bulan ini</a>
  </form>
</div>

{{-- RINGKASAN --}}
<div class="aq-stats aq-stats--4" style="margin-bottom:16px">
  <div class="aq-stat is-dark">
    <div class="aq-stat-label">Total sesi</div>
    <div class="aq-stat-value">{{ $summary['total'] }}</div>
    <div class="aq-stat-sub">{{ $summary['sessions_used'] }} sesi terpakai &middot; {{ $summary['members'] }} member</div>
  </div>
  <div class="aq-stat">
    <div class="aq-stat-label">Selesai</div>
    <div class="aq-stat-value">{{ $summary['done'] }}</div>
    <div class="aq-stat-sub">{{ $summary['ongoing'] }} berlangsung</div>
  </div>
  <div class="aq-stat">
    <div class="aq-stat-label">Terjadwal</div>
    <div class="aq-stat-value">{{ $summary['scheduled'] }}</div>
    <div class="aq-stat-sub">{{ $summary['cancelled'] }} dibatalkan</div>
  </div>
  <div class="aq-stat is-yellow">
    <div class="aq-stat-label">Tidak hadir</div>
    <div class="aq-stat-value">{{ $summary['missed'] }}</div>
    <div class="aq-stat-sub">Rata-rata {{ $summary['avg_minutes'] }} menit</div>
  </div>
</div>

{{-- PER MEMBER --}}
<div class="adm-card" style="margin-bottom:16px">
  <div class="adm-card-head">
    <h3>Ringkasan per member</h3>
    <small>{{ $byMember->count() }} member</small>
  </div>

  @if ($byMember->count())
    <div class="aq-table-wrap">
      <table class="aq-table">
        <thead>
          <tr>
            <th>Member</th>
            <th>PT</th>
            <th>Paket</th>
            <th>Presensi</th>
            <th>Sesi terpakai</th>
            <th>Selesai</th>
            <th>Tidak hadir</th>
            <th>Total durasi</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($byMember as $m)
            <tr>
              <td>
                <div class="strong">{{ $m['name'] }}</div>
                <div style="font-size:11px;color:var(--muted)">
                  {{ $m['member_code'] }} &middot; {{ $m['gender_label'] }}
                </div>
              </td>
              <td>{{ $m['trainer'] }}</td>
              <td style="font-size:11.5px">{{ $m['package'] }}</td>
              <td class="num">{{ $m['sessions'] }}</td>
              <td class="num">{{ $m['sessions_used'] }}</td>
              <td class="num" style="color:var(--ok)">{{ $m['done'] }}</td>
              <td class="num" style="color:var(--danger)">{{ $m['missed'] }}</td>
              <td class="num">{{ $m['total_label'] }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @else
    <div class="aq-empty">
      <i class="fa-solid fa-user-tie"></i>
      <h4>Belum ada sesi PT</h4>
      <p>Tidak ada sesi Personal Trainer pada periode ini.</p>
    </div>
  @endif
</div>

{{-- PER TRAINER --}}
@if ($byTrainer->count())
  <div class="adm-card" style="margin-bottom:16px">
    <div class="adm-card-head">
      <h3>Ringkasan per Personal Trainer</h3>
      <small>{{ $byTrainer->count() }} PT</small>
    </div>

    <div class="aq-table-wrap">
      <table class="aq-table">
        <thead>
          <tr>
            <th>Personal Trainer</th>
            <th>Presensi</th>
            <th>Sesi terpakai</th>
            <th>Selesai</th>
            <th>Tidak hadir</th>
            <th>Member</th>
            <th>Total durasi</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($byTrainer as $t)
            <tr>
              <td class="strong">{{ $t['trainer'] }}</td>
              <td class="num">{{ $t['sessions'] }}</td>
              <td class="num">{{ $t['sessions_used'] }}</td>
              <td class="num" style="color:var(--ok)">{{ $t['done'] }}</td>
              <td class="num" style="color:var(--danger)">{{ $t['missed'] }}</td>
              <td class="num">{{ $t['members'] }}</td>
              <td class="num">{{ $t['total_label'] }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
@endif

{{-- DETAIL SESI --}}
<div class="adm-card">
  <div class="adm-card-head">
    <h3>Detail sesi</h3>
    <small>{{ $periodLabel }} &middot; {{ $rows->count() }} sesi</small>
  </div>

  @if ($rows->count())
    <div class="aq-table-wrap">
      <table class="aq-table">
        <thead>
          <tr>
            <th>#</th>
            <th>Tanggal</th>
            <th>Jam</th>
            <th>Member</th>
            <th>PT</th>
            <th>Paket</th>
            <th>Masuk</th>
            <th>Keluar</th>
            <th>Durasi</th>
            <th>Sesi</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($rows as $r)
            <tr>
              <td class="num">{{ $r['no'] }}</td>
              <td class="num">{{ $r['date']?->translatedFormat('d M Y') }}</td>
              <td class="num">{{ $r['time_range'] }}</td>
              <td>
                <div class="strong">{{ $r['name'] }}</div>
                <div style="font-size:11px;color:var(--muted)">
                  {{ $r['member_code'] }} &middot; {{ $r['gender_label'] }}
                </div>
              </td>
              <td>{{ $r['trainer'] }}</td>
              <td style="font-size:11.5px">
                {{ $r['package'] }}
                <div style="color:var(--muted)">Sesi #{{ $r['session_no'] }}</div>
              </td>
              <td class="num">{{ $r['checked_in'] }}</td>
              <td class="num">{{ $r['checked_out'] }}</td>
              <td class="num">{{ $r['duration_label'] }}</td>
              <td class="num">
                @if ($r['sessions_used'] > 1)
                  <span class="aq-badge aq-badge-warn">{{ $r['sessions_used'] }} sesi</span>
                @else
                  {{ $r['sessions_used'] }}
                @endif
              </td>
              <td>
                <span class="aq-badge aq-badge-{{ match($r['status']) {
                  'done' => 'ok',
                  'ongoing' => 'ok',
                  'scheduled' => 'warn',
                  'missed' => 'danger',
                  'cancelled' => 'danger',
                  default => 'muted',
                } }}">{{ $r['status_label'] }}</span>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @else
    <div class="aq-empty">
      <i class="fa-solid fa-calendar"></i>
      <h4>Belum ada sesi</h4>
      <p>Tidak ada sesi Personal Trainer pada periode ini.</p>
    </div>
  @endif

  <p style="font-size:11.5px;line-height:1.6;color:var(--muted);margin:14px 0 0">
    Satu baris = satu sesi Personal Trainer. Sesi yang belum check-in tetap muncul
    supaya sesi terlewat bisa ditindaklanjuti.
    File Excel berisi tiga sheet: <strong>Detail Sesi</strong>, <strong>Per Member</strong>, dan <strong>Per Trainer</strong>.
  </p>
</div>

@endsection
