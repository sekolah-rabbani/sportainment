@extends('admin.aqwa.layouts.app')

@section('title', 'Laporan AQWA')
@section('crumb', 'Penjualan')
@section('heading', 'Laporan')

@section('content')

<div class="adm-card" style="margin-bottom:16px">
  <div class="adm-card-head">
    <h3>Periode</h3>
    <small>{{ $dari->format('d M Y') }} – {{ $sampai->format('d M Y') }}</small>
  </div>

  <form method="GET" action="{{ route('admin.aqwa.report.index') }}" class="aq-filters" style="margin-bottom:0">
    <input type="date" name="dari" value="{{ $dari->toDateString() }}">
    <input type="date" name="sampai" value="{{ $sampai->toDateString() }}">
    <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm">
      <i class="fa-solid fa-filter"></i> Tampilkan
    </button>
    <a class="adm-btn adm-btn-ghost adm-btn-sm" href="{{ route('admin.aqwa.report.index') }}">Bulan ini</a>
  </form>
</div>

<div class="aq-stats">
  <div class="aq-stat is-dark">
    <div class="aq-stat-label">Pendapatan</div>
    <div class="aq-stat-value">Rp {{ number_format($penjualan['pendapatan'], 0, ',', '.') }}</div>
    <div class="aq-stat-sub">{{ $penjualan['lunas'] }} pesanan lunas</div>
  </div>
  <div class="aq-stat is-yellow">
    <div class="aq-stat-label">Check-in</div>
    <div class="aq-stat-value">{{ number_format($presensi['total'], 0, ',', '.') }}</div>
    <div class="aq-stat-sub">{{ $presensi['unik'] }} member unik</div>
  </div>
  <div class="aq-stat">
    <div class="aq-stat-label">Rata-rata sesi</div>
    <div class="aq-stat-value">{{ intdiv($rataMenit, 60) }}j {{ $rataMenit % 60 }}m</div>
    <div class="aq-stat-sub">{{ $presensi['selesai'] }} sesi selesai</div>
  </div>
  <div class="aq-stat">
    <div class="aq-stat-label">Total diskon</div>
    <div class="aq-stat-value">Rp {{ number_format($penjualan['diskon'], 0, ',', '.') }}</div>
    <div class="aq-stat-sub">{{ $penjualan['order'] }} pesanan dibuat</div>
  </div>
</div>

<div style="display:grid;grid-template-columns:minmax(0,1.5fr) minmax(0,1fr);gap:16px;align-items:start" class="aq-detail-grid">

  <div>
    {{-- GRAFIK HARIAN --}}
    <div class="adm-card" style="margin-bottom:16px">
      <div class="adm-card-head">
        <h3>Check-in harian</h3>
        <small>{{ count($harian) }} hari</small>
      </div>

      @if (count($harian))
        <div class="aq-chart">
          @foreach ($harian as $row)
            <div class="aq-chart-col" title="{{ $row['label'] }}: {{ $row['checkin'] }} check-in, Rp {{ number_format($row['nilai'], 0, ',', '.') }}">
              <div class="aq-chart-bars">
                <span class="aq-chart-bar is-checkin" style="height:{{ max(3, round($row['checkin'] / $maxCheckin * 100)) }}%"></span>
              </div>
              <span class="aq-chart-label">{{ $row['label'] }}</span>
            </div>
          @endforeach
        </div>
      @else
        <div class="aq-empty">
          <i class="fa-solid fa-chart-simple"></i>
          <h4>Tidak ada data</h4>
          <p>Belum ada presensi pada periode ini.</p>
        </div>
      @endif
    </div>

    {{-- PER PAKET --}}
    <div class="adm-card" style="margin-bottom:16px">
      <div class="adm-card-head"><h3>Penjualan per paket</h3></div>

      @if ($perPaket->count())
        <div class="aq-table-wrap">
          <table class="aq-table">
            <thead>
              <tr>
                <th>Paket</th>
                <th>Jumlah</th>
                <th>Nilai</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($perPaket as $row)
                <tr>
                  <td class="strong">{{ $row->plan?->name ?? 'Paket terhapus' }}</td>
                  <td class="num">{{ $row->jumlah }}</td>
                  <td class="num">Rp {{ number_format($row->nilai, 0, ',', '.') }}</td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @else
        <div class="aq-empty">
          <i class="fa-solid fa-tags"></i>
          <h4>Belum ada penjualan</h4>
          <p>Tidak ada pesanan lunas pada periode ini.</p>
        </div>
      @endif
    </div>

    {{-- MEMBER TERAKTIF --}}
    <div class="adm-card">
      <div class="adm-card-head"><h3>Member teraktif</h3></div>

      @if ($memberTeraktif->count())
        <div class="aq-sessions">
          @foreach ($memberTeraktif as $i => $row)
            <div class="aq-session">
              <span class="aq-session-no">{{ $i + 1 }}</span>
              <div class="aq-session-body">
                <strong>{{ $row->user?->name ?? '—' }}</strong>
                <small>{{ $row->user?->gender_label }}</small>
              </div>
              <span class="aq-badge aq-badge-navy">{{ $row->jumlah }}x</span>
            </div>
          @endforeach
        </div>
      @else
        <div class="aq-empty">
          <i class="fa-solid fa-users"></i>
          <h4>Belum ada data</h4>
          <p>Belum ada presensi pada periode ini.</p>
        </div>
      @endif
    </div>
  </div>

  <div>
    {{-- METODE BAYAR --}}
    <div class="adm-card" style="margin-bottom:16px">
      <div class="adm-card-head"><h3>Metode bayar</h3></div>

      @if ($perMetode->count())
        @php $totalMetode = max(1, $perMetode->sum('nilai')); @endphp
        <div class="aq-dist">
          @foreach ($perMetode as $row)
            <div class="aq-dist-row">
              <div class="aq-dist-head">
                <span>{{ ucfirst($row->payment_type) }}</span>
                <strong>Rp {{ number_format($row->nilai, 0, ',', '.') }}</strong>
              </div>
              <div class="aq-dist-bar">
                <span style="width:{{ round($row->nilai / $totalMetode * 100) }}%"></span>
              </div>
              <div style="font-size:11px;color:var(--muted);margin-top:3px">{{ $row->jumlah }} pesanan</div>
            </div>
          @endforeach
        </div>
      @else
        <div class="aq-empty">
          <i class="fa-solid fa-credit-card"></i>
          <h4>Belum ada data</h4>
          <p>Tidak ada pembayaran lunas.</p>
        </div>
      @endif
    </div>

    {{-- GENDER --}}
    <div class="adm-card">
      <div class="adm-card-head"><h3>Distribusi kategori</h3></div>

      @php $totalGender = max(1, $gender->sum('jumlah')); @endphp
      <div class="aq-dist">
        @foreach ($gender as $row)
          <div class="aq-dist-row">
            <div class="aq-dist-head">
              <span>{{ $row->gender === 'ikhwan' ? 'Laki-laki' : ($row->gender === 'akhwat' ? 'Perempuan' : 'Belum diisi') }}</span>
              <strong>{{ $row->jumlah }}</strong>
            </div>
            <div class="aq-dist-bar">
              <span style="width:{{ round($row->jumlah / $totalGender * 100) }}%"></span>
            </div>
          </div>
        @endforeach
      </div>
    </div>
  </div>
</div>

@endsection

@push('styles')
<style>
  .aq-chart {
    display: flex;
    align-items: flex-end;
    gap: 4px;
    height: 160px;
    padding-top: 8px;
    overflow-x: auto;
  }
  .aq-chart-col {
    flex: 1 0 22px;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 6px;
    height: 100%;
  }
  .aq-chart-bars {
    flex: 1 1 auto;
    width: 100%;
    display: flex;
    align-items: flex-end;
    justify-content: center;
  }
  .aq-chart-bar {
    width: 70%;
    max-width: 20px;
    border-radius: 6px 6px 3px 3px;
    background: linear-gradient(180deg, #fdcf0a, #e0b400);
  }
  .aq-chart-label {
    font-size: 9px;
    color: var(--muted);
    white-space: nowrap;
    transform: rotate(-45deg);
    transform-origin: center;
  }
  .aq-dist { display: flex; flex-direction: column; gap: 12px; }
  .aq-dist-head {
    display: flex;
    justify-content: space-between;
    font-size: 12.5px;
    margin-bottom: 5px;
  }
  .aq-dist-head strong { font-weight: 800; }
  .aq-dist-bar {
    height: 7px;
    border-radius: 999px;
    background: rgba(39, 58, 87, .1);
    overflow: hidden;
  }
  .aq-dist-bar span {
    display: block;
    height: 100%;
    border-radius: 999px;
    background: linear-gradient(90deg, #fdcf0a, #5b68e8);
  }
  @media (max-width: 980px) {
    .aq-detail-grid { grid-template-columns: 1fr !important; }
  }
</style>
@endpush
