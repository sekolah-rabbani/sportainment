@extends('admin.aqwa.layouts.app')

@section('title', 'Rekap KPK ' . $period)
@section('crumb', 'Pelanggan')
@section('heading', 'Rekap KPK ' . $period)

@section('content')

<div class="adm-card" style="margin-bottom:16px">
  <div class="adm-card-head">
    <h3>Rekap setoran KPK</h3>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
      <a href="{{ route('admin.aqwa.employee.export', ['periode' => $period]) }}" class="adm-btn adm-btn-primary adm-btn-sm">
        <i class="fa-solid fa-file-csv"></i> Unduh CSV
      </a>
      <a href="{{ route('admin.aqwa.employee.index') }}" class="adm-btn adm-btn-ghost adm-btn-sm">
        <i class="fa-solid fa-arrow-left"></i> Kembali
      </a>
    </div>
  </div>

  <form method="GET" action="{{ route('admin.aqwa.employee.recap') }}" style="display:flex;gap:8px;margin-bottom:16px;flex-wrap:wrap">
    <select name="periode" style="padding:10px 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
      @forelse ($periods as $p)
        <option value="{{ $p }}" @selected($p === $period)>{{ $p }}</option>
      @empty
        <option value="{{ $period }}" selected>{{ $period }}</option>
      @endforelse
    </select>
    <button type="submit" class="adm-btn adm-btn-ghost adm-btn-sm">Tampilkan</button>
  </form>

  <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:12px;margin-bottom:18px">
    <div style="border:1px solid var(--line);border-radius:12px;padding:14px;background:#fff">
      <small style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Total KPK</small>
      <strong style="font-size:18px">Rp {{ number_format($totalSemua, 0, ',', '.') }}</strong>
    </div>
    <div style="border:1px solid var(--line);border-radius:12px;padding:14px;background:#fff">
      <small style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Sudah lunas</small>
      <strong style="font-size:18px;color:var(--ok)">Rp {{ number_format($totalLunas, 0, ',', '.') }}</strong>
    </div>
    <div style="border:1px solid var(--line);border-radius:12px;padding:14px;background:#fff">
      <small style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Belum lunas</small>
      <strong style="font-size:18px;color:var(--danger)">Rp {{ number_format($totalSemua - $totalLunas, 0, ',', '.') }}</strong>
    </div>
    <div style="border:1px solid var(--line);border-radius:12px;padding:14px;background:#fff">
      <small style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Jumlah karyawan</small>
      <strong style="font-size:18px">{{ $rows->count() }}</strong>
    </div>
  </div>

  @if ($rows->count())
    <div class="aq-table-wrap">
      <table class="aq-table">
        <thead>
          <tr>
            <th>NIK</th>
            <th>Nama karyawan</th>
            <th>Status</th>
            <th>Akun</th>
            <th>Total KPK</th>
            <th>Lunas</th>
            <th>Belum</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($rows as $row)
            <tr>
              <td><code style="font-size:11px">{{ $row['nik'] }}</code></td>
              <td><strong>{{ $row['nama'] }}</strong></td>
              <td>
                @if ($row['kontrak'] === 1)
                  <span class="aq-badge aq-badge-ok">Aktif</span>
                @elseif ($row['kontrak'] === 0)
                  <span class="aq-badge aq-badge-danger">Tidak aktif</span>
                @else
                  <span class="aq-badge aq-badge-muted">Tidak ditemukan</span>
                @endif
              </td>
              <td>
                @foreach ($row['orders'] as $o)
                  <div style="font-size:11.5px;line-height:1.6">
                    {{ $o->user?->name ?? '—' }}
                    <span class="aq-badge {{ $o->status === 'paid' ? 'aq-badge-ok' : 'aq-badge-warn' }}" style="font-size:9.5px">
                      {{ $o->status_label }}
                    </span>
                  </div>
                @endforeach
              </td>
              <td class="num">Rp {{ number_format($row['total'], 0, ',', '.') }}</td>
              <td class="num" style="color:var(--ok)">Rp {{ number_format($row['lunas'], 0, ',', '.') }}</td>
              <td class="num" style="color:{{ $row['belum'] > 0 ? 'var(--danger)' : 'var(--muted)' }}">
                Rp {{ number_format($row['belum'], 0, ',', '.') }}
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>

    <p style="font-size:11.5px;line-height:1.6;color:var(--muted);margin:14px 0 0">
      Rekap ini dipakai untuk setoran ke HCD. Hanya pesanan berstatus
      <strong>lunas</strong> yang boleh dipotong dari gaji karyawan.
    </p>
  @else
    <div class="aq-empty" style="padding:28px">
      <i class="fa-solid fa-inbox"></i>
      <h4>Tidak ada pesanan KPK pada periode {{ $period }}</h4>
      <p>Pilih periode lain, atau tunggu member checkout dengan NIK karyawan.</p>
    </div>
  @endif
</div>

@endsection
