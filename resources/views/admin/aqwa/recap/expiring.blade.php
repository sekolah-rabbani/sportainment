@extends('admin.aqwa.layouts.app')

@section('title', 'Rekap Kadaluwarsa')
@section('crumb', 'Rekap & Laporan')
@section('heading', 'Rekap Member Akan Kadaluwarsa')

@section('content')

<div class="adm-card" style="margin-bottom:16px">
  <div class="adm-card-head">
    <h3>Filter periode</h3>
    <a href="{{ route('admin.aqwa.recap.expiring.export', ['dari' => $from->toDateString(), 'sampai' => $to->toDateString()]) }}"
       class="adm-btn adm-btn-primary adm-btn-sm">
      <i class="fa-solid fa-file-excel"></i> Unduh Excel
    </a>
  </div>

  <form method="GET" action="{{ route('admin.aqwa.recap.expiring') }}" style="display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end">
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
    <a href="{{ route('admin.aqwa.recap.expiring') }}" class="adm-btn adm-btn-ghost adm-btn-sm">Bulan ini</a>
  </form>
</div>

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px;margin-bottom:16px">
  <div style="border:1px solid var(--line);border-radius:12px;padding:12px 14px;background:#fff">
    <small style="display:block;font-size:10.5px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:4px">Akan berakhir</small>
    <strong style="font-size:18px">{{ $summary['total'] }}</strong>
  </div>
  <div style="border:1px solid var(--line);border-radius:12px;padding:12px 14px;background:#fff">
    <small style="display:block;font-size:10.5px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:4px">Habis ≤7 hari</small>
    <strong style="font-size:18px;color:var(--warn, #b8860b)">{{ $summary['this_week'] }}</strong>
  </div>
  <div style="border:1px solid var(--line);border-radius:12px;padding:12px 14px;background:#fff">
    <small style="display:block;font-size:10.5px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:4px">Sudah lewat</small>
    <strong style="font-size:18px;color:var(--danger)">{{ $summary['already_expired'] }}</strong>
  </div>
</div>

<div class="adm-card">
  <div class="adm-card-head">
    <h3>Member yang masa aktifnya berakhir</h3>
    <small>{{ $periodLabel }}</small>
  </div>

  <p style="font-size:12px;line-height:1.6;color:var(--muted);margin:0 0 14px">
    Dipakai untuk follow-up perpanjangan. Urut dari yang paling cepat berakhir.
  </p>

  @if ($rows->count())
    <div class="aq-table-wrap">
      <table class="aq-table">
        <thead>
          <tr>
            <th>No</th>
            <th>Nama</th>
            <th>Kode</th>
            <th>Kategori</th>
            <th>Kontak</th>
            <th>Paket</th>
            <th>Mulai</th>
            <th>Berakhir</th>
            <th>Sisa Hari</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($rows as $r)
            <tr>
              <td class="num">{{ $r['no'] }}</td>
              <td><strong>{{ $r['name'] }}</strong></td>
              <td><code style="font-size:11px">{{ $r['member_code'] }}</code></td>
              <td>{{ $r['gender_label'] }}</td>
              <td style="font-size:11.5px">{{ $r['phone'] }}</td>
              <td>{{ $r['plan'] }}</td>
              <td class="num">{{ $r['starts_at']?->format('d M Y') }}</td>
              <td class="num">{{ $r['ends_at']?->format('d M Y') }}</td>
              <td class="num">
                @if ($r['days_left'] < 0)
                  <span class="aq-badge aq-badge-danger" style="font-size:9.5px">Lewat {{ abs($r['days_left']) }}h</span>
                @elseif ($r['days_left'] <= 7)
                  <span class="aq-badge aq-badge-warn" style="font-size:9.5px">{{ $r['days_left'] }} hari</span>
                @else
                  {{ $r['days_left'] }} hari
                @endif
              </td>
              <td>
                <span class="aq-badge aq-badge-muted" style="font-size:9.5px">{{ $r['status'] }}</span>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @else
    <div class="aq-empty" style="padding:24px">
      <i class="fa-solid fa-circle-check"></i>
      <h4>Tidak ada yang berakhir</h4>
      <p>Tidak ada membership yang berakhir pada periode ini.</p>
    </div>
  @endif
</div>

@endsection
