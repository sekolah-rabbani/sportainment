@extends('admin.aqwa.layouts.app')

@section('title', 'Rekap Voucher')
@section('crumb', 'Rekap & Laporan')
@section('heading', 'Rekap Voucher')

@section('content')

<div class="adm-card" style="margin-bottom:16px">
  <div class="adm-card-head">
    <h3>Filter periode</h3>
    <a href="{{ route('admin.aqwa.recap.vouchers.export', ['dari' => $from->toDateString(), 'sampai' => $to->toDateString()]) }}"
       class="adm-btn adm-btn-primary adm-btn-sm">
      <i class="fa-solid fa-file-excel"></i> Unduh Excel
    </a>
  </div>

  <form method="GET" action="{{ route('admin.aqwa.recap.vouchers') }}" style="display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end">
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
    <a href="{{ route('admin.aqwa.recap.vouchers') }}" class="adm-btn adm-btn-ghost adm-btn-sm">Bulan ini</a>
  </form>
</div>

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px;margin-bottom:16px">
  <div style="border:1px solid var(--line);border-radius:12px;padding:12px 14px;background:#fff">
    <small style="display:block;font-size:10.5px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:4px">Kode dipakai</small>
    <strong style="font-size:18px">{{ $summary['codes'] }}</strong>
  </div>
  <div style="border:1px solid var(--line);border-radius:12px;padding:12px 14px;background:#fff">
    <small style="display:block;font-size:10.5px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:4px">Total pemakaian</small>
    <strong style="font-size:18px">{{ $summary['used'] }}</strong>
  </div>
  <div style="border:1px solid var(--line);border-radius:12px;padding:12px 14px;background:#fff">
    <small style="display:block;font-size:10.5px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:4px">Total diskon</small>
    <strong style="font-size:18px;color:var(--danger)">Rp {{ number_format($summary['discount'], 0, ',', '.') }}</strong>
  </div>
  <div style="border:1px solid var(--line);border-radius:12px;padding:12px 14px;background:#fff">
    <small style="display:block;font-size:10.5px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:4px">Pendapatan</small>
    <strong style="font-size:18px;color:var(--ok)">Rp {{ number_format($summary['revenue'], 0, ',', '.') }}</strong>
  </div>
</div>

<div class="adm-card">
  <div class="adm-card-head">
    <h3>Pemakaian voucher</h3>
    <small>{{ $periodLabel }}</small>
  </div>

  <p style="font-size:12px;line-height:1.6;color:var(--muted);margin:0 0 14px">
    Dihitung dari pesanan <strong>lunas</strong> yang memakai voucher pada periode ini.
  </p>

  @if ($rows->count())
    <div class="aq-table-wrap">
      <table class="aq-table">
        <thead>
          <tr>
            <th>No</th>
            <th>Kode</th>
            <th>Nama</th>
            <th>Tipe</th>
            <th>Sumber</th>
            <th>Pemakaian</th>
            <th>Total Diskon</th>
            <th>Pendapatan</th>
            <th>Member</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($rows as $r)
            <tr>
              <td class="num">{{ $r['no'] }}</td>
              <td><code style="font-size:11px">{{ $r['code'] }}</code></td>
              <td>{{ $r['name'] }}</td>
              <td style="font-size:11.5px">{{ $r['type_label'] }}</td>
              <td>
                <span class="aq-badge aq-badge-muted" style="font-size:9.5px">{{ $r['source'] }}</span>
              </td>
              <td class="num">{{ $r['used'] }}x</td>
              <td class="num" style="color:var(--danger)">Rp {{ number_format($r['discount'], 0, ',', '.') }}</td>
              <td class="num">Rp {{ number_format($r['revenue'], 0, ',', '.') }}</td>
              <td style="font-size:11px;color:var(--muted)">{{ $r['members'] }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @else
    <div class="aq-empty" style="padding:24px">
      <i class="fa-solid fa-ticket"></i>
      <h4>Tidak ada pemakaian voucher</h4>
      <p>Belum ada pesanan lunas yang memakai voucher pada periode ini.</p>
    </div>
  @endif
</div>

@endsection
