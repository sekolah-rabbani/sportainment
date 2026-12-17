@extends('admin.aqwa.layouts.app')

@section('title', 'Rekap KPK')
@section('crumb', 'Penjualan')
@section('heading', 'Rekap Tagihan KPK')

@section('content')

<div class="adm-card" style="margin-bottom:16px">
  <div class="adm-card-head">
    <h3>Filter periode</h3>
    <a href="{{ route('admin.aqwa.recap.kpk.export', ['periode' => $period]) }}" class="adm-btn adm-btn-primary adm-btn-sm">
      <i class="fa-solid fa-file-excel"></i> Unduh Excel
    </a>
  </div>

  <form method="GET" action="{{ route('admin.aqwa.recap.kpk') }}" style="display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end">
    <div>
      <label style="display:block;font-size:10.5px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:4px">Periode</label>
      <select name="periode" style="padding:9px 11px;border:1px solid var(--line-strong);border-radius:9px;background:#fff;font-size:13px">
        @forelse ($periods as $p)
          <option value="{{ $p }}" @selected($p === $period)>{{ $p }}</option>
        @empty
          <option value="{{ $period }}" selected>{{ $period }}</option>
        @endforelse
      </select>
    </div>
    <button type="submit" class="adm-btn adm-btn-ghost adm-btn-sm">Tampilkan</button>
  </form>
</div>

<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px;margin-bottom:16px">
  <div style="border:1px solid var(--line);border-radius:12px;padding:12px 14px;background:#fff">
    <small style="display:block;font-size:10.5px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:4px">Jumlah NIK</small>
    <strong style="font-size:18px">{{ $summary['nik'] }}</strong>
  </div>
  <div style="border:1px solid var(--line);border-radius:12px;padding:12px 14px;background:#fff">
    <small style="display:block;font-size:10.5px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:4px">Total tagihan</small>
    <strong style="font-size:18px">Rp {{ number_format($summary['total'], 0, ',', '.') }}</strong>
  </div>
  <div style="border:1px solid var(--line);border-radius:12px;padding:12px 14px;background:#fff">
    <small style="display:block;font-size:10.5px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:4px">Sudah lunas</small>
    <strong style="font-size:18px;color:var(--ok)">Rp {{ number_format($summary['paid'], 0, ',', '.') }}</strong>
  </div>
  <div style="border:1px solid var(--line);border-radius:12px;padding:12px 14px;background:#fff">
    <small style="display:block;font-size:10.5px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:4px">Belum lunas</small>
    <strong style="font-size:18px;color:var(--danger)">Rp {{ number_format($summary['unpaid'], 0, ',', '.') }}</strong>
  </div>
</div>

<div class="adm-card">
  <div class="adm-card-head">
    <h3>Tagihan KPK per NIK</h3>
    <small>Periode {{ $period }}</small>
  </div>

  <p style="font-size:12px;line-height:1.6;color:var(--muted);margin:0 0 14px">
    Rekap ini dipakai untuk setoran ke HCD. Hanya pesanan berstatus
    <strong>lunas</strong> yang boleh dipotong dari gaji karyawan.
  </p>

  @if ($rows->count())
    <div class="aq-table-wrap">
      <table class="aq-table">
        <thead>
          <tr>
            <th>No</th>
            <th>NIK</th>
            <th>Nama Karyawan</th>
            <th>Akun AQWA</th>
            <th>Pesanan</th>
            <th>Total Tagihan</th>
            <th>Sudah Lunas</th>
            <th>Belum Lunas</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($rows as $r)
            <tr>
              <td class="num">{{ $r['no'] }}</td>
              <td><code style="font-size:11px">{{ $r['nik'] }}</code></td>
              <td><strong>{{ $r['employee_name'] }}</strong></td>
              <td style="font-size:11.5px">{{ $r['accounts'] }}</td>
              <td class="num">{{ $r['orders'] }}</td>
              <td class="num">Rp {{ number_format($r['total'], 0, ',', '.') }}</td>
              <td class="num" style="color:var(--ok)">Rp {{ number_format($r['paid'], 0, ',', '.') }}</td>
              <td class="num" style="color:{{ $r['unpaid'] > 0 ? 'var(--danger)' : 'var(--muted)' }}">
                Rp {{ number_format($r['unpaid'], 0, ',', '.') }}
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @else
    <div class="aq-empty" style="padding:24px">
      <i class="fa-solid fa-inbox"></i>
      <h4>Tidak ada tagihan KPK</h4>
      <p>Belum ada pesanan KPK pada periode {{ $period }}.</p>
    </div>
  @endif
</div>

@endsection
