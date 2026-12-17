@extends('admin.aqwa.layouts.app')

@section('title', 'Rekap Pendapatan')
@section('crumb', 'Rekap & Laporan')
@section('heading', 'Rekap Pendapatan')

@section('content')

<div class="adm-card" style="margin-bottom:16px">
  <div class="adm-card-head">
    <h3>Filter periode</h3>
    <a href="{{ route('admin.aqwa.recap.revenue.export', ['dari' => $from->toDateString(), 'sampai' => $to->toDateString()]) }}"
       class="adm-btn adm-btn-primary adm-btn-sm">
      <i class="fa-solid fa-file-excel"></i> Unduh Excel
    </a>
  </div>

  <form method="GET" action="{{ route('admin.aqwa.recap.revenue') }}" style="display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end">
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
    <a href="{{ route('admin.aqwa.recap.revenue') }}" class="adm-btn adm-btn-ghost adm-btn-sm">Bulan ini</a>
  </form>
</div>

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px;margin-bottom:16px">
  <div style="border:1px solid var(--line);border-radius:12px;padding:12px 14px;background:#fff">
    <small style="display:block;font-size:10.5px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:4px">Jumlah pesanan</small>
    <strong style="font-size:18px">{{ $summary['orders'] }}</strong>
  </div>
  <div style="border:1px solid var(--line);border-radius:12px;padding:12px 14px;background:#fff">
    <small style="display:block;font-size:10.5px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:4px">Bruto</small>
    <strong style="font-size:18px">Rp {{ number_format($summary['gross'], 0, ',', '.') }}</strong>
  </div>
  <div style="border:1px solid var(--line);border-radius:12px;padding:12px 14px;background:#fff">
    <small style="display:block;font-size:10.5px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:4px">Diskon</small>
    <strong style="font-size:18px;color:var(--danger)">Rp {{ number_format($summary['discount'], 0, ',', '.') }}</strong>
  </div>
  <div style="border:1px solid var(--line);border-radius:12px;padding:12px 14px;background:#fff">
    <small style="display:block;font-size:10.5px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:4px">Netto</small>
    <strong style="font-size:18px;color:var(--ok)">Rp {{ number_format($summary['net'], 0, ',', '.') }}</strong>
  </div>
</div>

<div class="adm-card">
  <div class="adm-card-head">
    <h3>Pendapatan per metode pembayaran</h3>
    <small>{{ $periodLabel }}</small>
  </div>

  @if ($rows->count())
    <div class="aq-table-wrap">
      <table class="aq-table">
        <thead>
          <tr>
            <th>Metode Pembayaran</th>
            <th>Pesanan</th>
            <th>Bruto</th>
            <th>Diskon</th>
            <th>Netto</th>
            <th>Paket</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($rows as $r)
            <tr>
              <td><strong>{{ $r['method'] }}</strong></td>
              <td class="num">{{ $r['orders'] }}</td>
              <td class="num">Rp {{ number_format($r['gross'], 0, ',', '.') }}</td>
              <td class="num" style="color:var(--danger)">Rp {{ number_format($r['discount'], 0, ',', '.') }}</td>
              <td class="num" style="color:var(--ok)">Rp {{ number_format($r['net'], 0, ',', '.') }}</td>
              <td style="font-size:11px;color:var(--muted)">{{ $r['plans'] }}</td>
            </tr>
          @endforeach
        </tbody>
        <tfoot>
          <tr style="background:#f7f7fa;font-weight:800">
            <td>TOTAL</td>
            <td class="num">{{ $summary['orders'] }}</td>
            <td class="num">Rp {{ number_format($summary['gross'], 0, ',', '.') }}</td>
            <td class="num">Rp {{ number_format($summary['discount'], 0, ',', '.') }}</td>
            <td class="num">Rp {{ number_format($summary['net'], 0, ',', '.') }}</td>
            <td></td>
          </tr>
        </tfoot>
      </table>
    </div>
  @else
    <div class="aq-empty" style="padding:24px">
      <i class="fa-solid fa-chart-line"></i>
      <h4>Tidak ada pendapatan</h4>
      <p>Belum ada pesanan lunas pada periode ini.</p>
    </div>
  @endif
</div>

@endsection
