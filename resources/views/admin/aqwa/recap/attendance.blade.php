@extends('admin.aqwa.layouts.app')

@section('title', 'Rekap Presensi')
@section('crumb', 'Penjualan')
@section('heading', 'Rekap Presensi')

@section('content')

<div class="adm-card" style="margin-bottom:16px">
  <div class="adm-card-head">
    <h3>Filter periode</h3>
    <a href="{{ route('admin.aqwa.recap.attendance.export', ['dari' => $from->toDateString(), 'sampai' => $to->toDateString()]) }}"
       class="adm-btn adm-btn-primary adm-btn-sm">
      <i class="fa-solid fa-file-excel"></i> Unduh Excel
    </a>
  </div>

  <form method="GET" action="{{ route('admin.aqwa.recap.attendance') }}" style="display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end">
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
    <a href="{{ route('admin.aqwa.recap.attendance') }}" class="adm-btn adm-btn-ghost adm-btn-sm">Bulan ini</a>
  </form>
</div>

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px;margin-bottom:16px">
  <div style="border:1px solid var(--line);border-radius:12px;padding:12px 14px;background:#fff">
    <small style="display:block;font-size:10.5px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:4px">Total kunjungan</small>
    <strong style="font-size:18px">{{ $summary['visits'] }}</strong>
  </div>
  <div style="border:1px solid var(--line);border-radius:12px;padding:12px 14px;background:#fff">
    <small style="display:block;font-size:10.5px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:4px">Member unik</small>
    <strong style="font-size:18px">{{ $summary['members'] }}</strong>
  </div>
  <div style="border:1px solid var(--line);border-radius:12px;padding:12px 14px;background:#fff">
    <small style="display:block;font-size:10.5px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:4px">Selesai (ada keluar)</small>
    <strong style="font-size:18px">{{ $summary['completed'] }}</strong>
  </div>
  <div style="border:1px solid var(--line);border-radius:12px;padding:12px 14px;background:#fff">
    <small style="display:block;font-size:10.5px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:4px">Rata-rata durasi</small>
    <strong style="font-size:18px">{{ $summary['avg_minutes'] }} menit</strong>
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
            <th>Nama</th>
            <th>Kode</th>
            <th>Kategori</th>
            <th>Kunjungan</th>
            <th>Pertama</th>
            <th>Terakhir</th>
            <th>Total durasi</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($byMember as $m)
            <tr>
              <td><strong>{{ $m['name'] }}</strong><div style="font-size:11px;color:var(--muted)">{{ $m['phone'] }}</div></td>
              <td><code style="font-size:11px">{{ $m['member_code'] }}</code></td>
              <td>{{ $m['gender_label'] }}</td>
              <td class="num">{{ $m['visits'] }}x</td>
              <td class="num">{{ $m['first_visit']?->format('d M Y') }}</td>
              <td class="num">{{ $m['last_visit']?->format('d M Y') }}</td>
              <td class="num">{{ $m['total_label'] }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @else
    <div class="aq-empty" style="padding:24px">
      <i class="fa-solid fa-calendar-xmark"></i>
      <h4>Tidak ada presensi</h4>
      <p>Belum ada kunjungan pada periode ini.</p>
    </div>
  @endif
</div>

{{-- DETAIL PER KUNJUNGAN --}}
<div class="adm-card">
  <div class="adm-card-head">
    <h3>Detail kunjungan</h3>
    <small>{{ $periodLabel }}</small>
  </div>

  @if ($rows->count())
    <div class="aq-table-wrap">
      <table class="aq-table">
        <thead>
          <tr>
            <th>No</th>
            <th>Tanggal</th>
            <th>Nama</th>
            <th>Kode</th>
            <th>Masuk</th>
            <th>Keluar</th>
            <th>Durasi</th>
            <th>Sumber</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($rows as $r)
            <tr>
              <td class="num">{{ $r['no'] }}</td>
              <td class="num">{{ $r['date']?->format('d M Y') }}</td>
              <td>{{ $r['name'] }}</td>
              <td><code style="font-size:11px">{{ $r['member_code'] }}</code></td>
              <td class="num">{{ $r['checked_in'] }}</td>
              <td class="num">{{ $r['checked_out'] }}</td>
              <td class="num">{{ $r['duration_label'] }}</td>
              <td>
                <span class="aq-badge {{ $r['source'] === 'Admin' ? 'aq-badge-warn' : 'aq-badge-muted' }}" style="font-size:9.5px">
                  {{ $r['source'] }}
                </span>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @else
    <div class="aq-empty" style="padding:24px">
      <i class="fa-solid fa-calendar-xmark"></i>
      <h4>Tidak ada data</h4>
      <p>Pilih periode lain.</p>
    </div>
  @endif
</div>

@endsection
