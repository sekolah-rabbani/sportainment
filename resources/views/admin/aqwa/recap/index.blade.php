@extends('admin.aqwa.layouts.app')

@section('title', 'Rekap Penerimaan')
@section('crumb', 'Penjualan')
@section('heading', 'Rekap Penerimaan')

@section('content')

<div class="adm-card" style="margin-bottom:16px">
  <div class="adm-card-head">
    <h3>Filter periode</h3>
    <a href="{{ route('admin.aqwa.recap.export', ['dari' => $from->toDateString(), 'sampai' => $to->toDateString()]) }}"
       class="adm-btn adm-btn-primary adm-btn-sm">
      <i class="fa-solid fa-file-excel"></i> Unduh Excel
    </a>
  </div>

  <form method="GET" action="{{ route('admin.aqwa.recap.index') }}" style="display:flex;gap:8px;flex-wrap:wrap;align-items:flex-end">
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
    <a href="{{ route('admin.aqwa.recap.index') }}" class="adm-btn adm-btn-ghost adm-btn-sm">Bulan ini</a>
  </form>
</div>

{{-- RINGKASAN --}}
<div class="aq-stats" style="margin-bottom:16px">
  <div class="aq-stat is-dark">
    <div class="aq-stat-label">Total penerimaan</div>
    <div class="aq-stat-value">Rp {{ number_format($summary['total'], 0, ',', '.') }}</div>
    <div class="aq-stat-sub">{{ $summary['count'] }} transaksi</div>
  </div>
  <div class="aq-stat">
    <div class="aq-stat-label">Gym</div>
    <div class="aq-stat-value">Rp {{ number_format($summary['gym'], 0, ',', '.') }}</div>
    <div class="aq-stat-sub">{{ $gymRows->count() }} transaksi</div>
  </div>
  <div class="aq-stat is-yellow">
    <div class="aq-stat-label">Personal Trainer</div>
    <div class="aq-stat-value">Rp {{ number_format($summary['pt'], 0, ',', '.') }}</div>
    <div class="aq-stat-sub">{{ $summary['pt_count'] }} transaksi</div>
  </div>
</div>

{{-- REKAP GYM --}}
<div class="adm-card" style="margin-bottom:16px">
  <div class="adm-card-head">
    <h3>Rekap Penerimaan Gym</h3>
    <small>{{ $periodLabel }} &middot; {{ $gymRows->count() }} transaksi</small>
  </div>

  <div style="overflow-x:auto">
    <table style="width:100%;border-collapse:collapse;font-size:12.5px;background:#fff">
      <thead>
        <tr>
          @foreach (['No', 'Tanggal Daftar', 'Tanggal Gabung', 'Nama Lengkap', 'Ikhwan / Akhwat', 'Nomor HP', 'Paket Member', 'Nominal', 'Waktu Latihan'] as $th)
            <th style="padding:10px 8px;border:1px solid #000;background:#d9d9d9;font-weight:800;text-align:center;white-space:nowrap">
              {{ $th }}
            </th>
          @endforeach
        </tr>
      </thead>
      <tbody>
        @forelse ($gymRows as $i => $row)
          <tr>
            <td style="padding:8px;border:1px solid #000;text-align:center">{{ $i + 1 }}</td>
            <td style="padding:8px;border:1px solid #000;text-align:center;white-space:nowrap">
              {{ $row['registered_at']?->translatedFormat('d/m/Y') ?? '-' }}
            </td>
            <td style="padding:8px;border:1px solid #000;text-align:center;white-space:nowrap">
              {{ $row['joined_at']?->translatedFormat('d/m/Y') ?? '-' }}
            </td>
            <td style="padding:8px;border:1px solid #000">{{ $row['name'] }}</td>
            <td style="padding:8px;border:1px solid #000;text-align:center">{{ $row['gender_label'] }}</td>
            <td style="padding:8px;border:1px solid #000;white-space:nowrap">{{ $row['phone'] }}</td>
            <td style="padding:8px;border:1px solid #000">{{ $row['plan'] }}</td>
            <td style="padding:8px;border:1px solid #000;text-align:right;white-space:nowrap">
              {{ number_format($row['gym_amount'], 0, ',', '.') }}
            </td>
            <td style="padding:8px;border:1px solid #000">{{ $row['training_time'] }}</td>
          </tr>
        @empty
          <tr>
            <td colspan="9" style="padding:24px;border:1px solid #000;text-align:center;color:var(--muted)">
              Tidak ada penerimaan gym pada periode ini.
            </td>
          </tr>
        @endforelse
      </tbody>
      @if ($gymRows->count())
        <tfoot>
          <tr>
            <td colspan="7" style="padding:10px 8px;border:1px solid #000;background:#f2f2f2;text-align:right;font-weight:800">
              TOTAL GYM ({{ $gymRows->count() }} transaksi)
            </td>
            <td style="padding:10px 8px;border:1px solid #000;background:#f2f2f2;text-align:right;font-weight:800;white-space:nowrap">
              {{ number_format($summary['gym'], 0, ',', '.') }}
            </td>
            <td style="padding:10px 8px;border:1px solid #000;background:#f2f2f2"></td>
          </tr>
        </tfoot>
      @endif
    </table>
  </div>
</div>

{{-- REKAP PERSONAL TRAINER --}}
<div class="adm-card">
  <div class="adm-card-head">
    <h3>Rekap Penerimaan Personal Trainer</h3>
    <small>{{ $periodLabel }} &middot; {{ $ptRows->count() }} transaksi</small>
  </div>

  <div style="overflow-x:auto">
    <table style="width:100%;border-collapse:collapse;font-size:12.5px;background:#fff">
      <thead>
        <tr>
          @foreach (['No', 'Tanggal Daftar', 'Tanggal Lunas', 'Nama Lengkap', 'Ikhwan / Akhwat', 'Nomor HP', 'Paket PT', 'Nominal'] as $th)
            <th style="padding:10px 8px;border:1px solid #000;background:#e4dcf5;font-weight:800;text-align:center;white-space:nowrap">
              {{ $th }}
            </th>
          @endforeach
        </tr>
      </thead>
      <tbody>
        @forelse ($ptRows as $i => $row)
          <tr>
            <td style="padding:8px;border:1px solid #000;text-align:center">{{ $i + 1 }}</td>
            <td style="padding:8px;border:1px solid #000;text-align:center;white-space:nowrap">
              {{ $row['registered_at']?->translatedFormat('d/m/Y') ?? '-' }}
            </td>
            <td style="padding:8px;border:1px solid #000;text-align:center;white-space:nowrap">
              {{ $row['paid_at']?->translatedFormat('d/m/Y') ?? '-' }}
            </td>
            <td style="padding:8px;border:1px solid #000">{{ $row['name'] }}</td>
            <td style="padding:8px;border:1px solid #000;text-align:center">{{ $row['gender_label'] }}</td>
            <td style="padding:8px;border:1px solid #000;white-space:nowrap">{{ $row['phone'] }}</td>
            <td style="padding:8px;border:1px solid #000">{{ $row['pt_plan'] }}</td>
            <td style="padding:8px;border:1px solid #000;text-align:right;white-space:nowrap">
              {{ number_format($row['pt_amount'], 0, ',', '.') }}
            </td>
          </tr>
        @empty
          <tr>
            <td colspan="8" style="padding:24px;border:1px solid #000;text-align:center;color:var(--muted)">
              Tidak ada penerimaan Personal Trainer pada periode ini.
            </td>
          </tr>
        @endforelse
      </tbody>
      @if ($ptRows->count())
        <tfoot>
          <tr>
            <td colspan="7" style="padding:10px 8px;border:1px solid #000;background:#f2f2f2;text-align:right;font-weight:800">
              TOTAL PT ({{ $ptRows->count() }} transaksi)
            </td>
            <td style="padding:10px 8px;border:1px solid #000;background:#f2f2f2;text-align:right;font-weight:800;white-space:nowrap">
              {{ number_format($summary['pt'], 0, ',', '.') }}
            </td>
          </tr>
        </tfoot>
      @endif
    </table>
  </div>

  <p style="font-size:11.5px;line-height:1.6;color:var(--muted);margin:14px 0 0">
    Satu baris = satu pesanan <strong>lunas</strong> pada periode.
    Pesanan yang berisi membership + PT muncul di <strong>kedua tabel</strong>:
    nominal gym di tabel Gym, nominal PT di tabel PT.
    File Excel yang diunduh berisi dua sheet: <strong>Gym</strong> dan <strong>Personal Trainer</strong>.
  </p>
</div>

@endsection
