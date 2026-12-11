@extends('admin.aqwa.layouts.app')

@section('title', 'Dashboard AQWA')
@section('crumb', 'AQWA')
@section('heading', 'Dashboard')

@section('content')

@php
  $growthOrder = $orderBulanLalu > 0
      ? round(($orderBulanIni - $orderBulanLalu) / $orderBulanLalu * 100)
      : ($orderBulanIni > 0 ? 100 : 0);

  $growthPendapatan = $pendapatanBulanLalu > 0
      ? round(($pendapatanBulanIni - $pendapatanBulanLalu) / $pendapatanBulanLalu * 100)
      : ($pendapatanBulanIni > 0 ? 100 : 0);
@endphp

<div class="aq-stats">
  <div class="aq-stat is-dark">
    <div class="aq-stat-label">Member aktif</div>
    <div class="aq-stat-value">{{ number_format($memberAktif, 0, ',', '.') }}</div>
    <div class="aq-stat-sub">{{ number_format($totalMember, 0, ',', '.') }} total terdaftar</div>
  </div>

  <div class="aq-stat is-yellow">
    <div class="aq-stat-label">Di dalam gym</div>
    <div class="aq-stat-value">{{ number_format($diDalam, 0, ',', '.') }}</div>
    <div class="aq-stat-sub">{{ $checkinHariIni }} check-in hari ini</div>
  </div>

  <div class="aq-stat">
    <div class="aq-stat-label">Pendapatan bulan ini</div>
    <div class="aq-stat-value">Rp {{ number_format($pendapatanBulanIni, 0, ',', '.') }}</div>
    <div class="aq-stat-sub">
      @if ($growthPendapatan > 0)
        <span style="color:var(--ok)">▲ {{ $growthPendapatan }}%</span>
      @elseif ($growthPendapatan < 0)
        <span style="color:var(--danger)">▼ {{ abs($growthPendapatan) }}%</span>
      @else
        sama dengan bulan lalu
      @endif
    </div>
  </div>

  <div class="aq-stat">
    <div class="aq-stat-label">Pesanan bulan ini</div>
    <div class="aq-stat-value">{{ number_format($orderBulanIni, 0, ',', '.') }}</div>
    <div class="aq-stat-sub">
      @if ($growthOrder > 0)
        <span style="color:var(--ok)">▲ {{ $growthOrder }}%</span>
      @elseif ($growthOrder < 0)
        <span style="color:var(--danger)">▼ {{ abs($growthOrder) }}%</span>
      @else
        sama dengan bulan lalu
      @endif
    </div>
  </div>
</div>

@if ($menungguVerifikasi > 0 || $belumBayar > 0)
  <div class="adm-alert adm-alert-warning" style="margin-bottom:16px">
    <i class="fa-solid fa-triangle-exclamation"></i>
    <span>
      @if ($menungguVerifikasi > 0)
        <strong>{{ $menungguVerifikasi }}</strong> pembayaran menunggu verifikasi.
      @endif
      @if ($belumBayar > 0)
        <strong>{{ $belumBayar }}</strong> pesanan belum dibayar.
      @endif
      <a href="{{ route('admin.aqwa.order.index', ['status' => 'unpaid']) }}" style="text-decoration:underline;font-weight:700">Lihat pesanan</a>
    </span>
  </div>
@endif

<div class="adm-grid-2" style="display:grid;grid-template-columns:minmax(0,1.6fr) minmax(0,1fr);gap:16px;align-items:start">

  <div>
    {{-- TREN --}}
    <div class="adm-card" style="margin-bottom:16px">
      <div class="adm-card-head">
        <h3>Tren 14 hari</h3>
        <small>Check-in &amp; pesanan</small>
      </div>

      <div class="aq-chart">
        @foreach ($tren as $row)
          <div class="aq-chart-col" title="{{ $row['label'] }}: {{ $row['checkin'] }} check-in, {{ $row['order'] }} pesanan">
            <div class="aq-chart-bars">
              <span class="aq-chart-bar is-checkin" style="height:{{ max(3, round($row['checkin'] / $maxCheckin * 100)) }}%"></span>
            </div>
            <span class="aq-chart-label">{{ $row['label'] }}</span>
          </div>
        @endforeach
      </div>

      <div class="aq-chart-legend">
        <span><i class="aq-dot is-checkin"></i> Check-in</span>
      </div>
    </div>

    {{-- SEDANG DI DALAM --}}
    <div class="adm-card" style="margin-bottom:16px">
      <div class="adm-card-head">
        <h3>Sedang di dalam gym</h3>
        <small>{{ $diDalam }} orang</small>
      </div>

      @if ($sedangDiDalam->count())
        <div class="aq-sessions">
          @foreach ($sedangDiDalam as $row)
            <div class="aq-session is-open">
              <span class="aq-session-no">{{ $row->user?->initials ?? '?' }}</span>
              <div class="aq-session-body">
                <strong>{{ $row->user?->name ?? 'Member terhapus' }}</strong>
                <small>
                  Masuk {{ $row->checked_in_at?->format('H:i') }}
                  &middot; {{ $row->source_label }}
                  @if ($row->user)
                    &middot; {{ $row->user->gender_label }}
                  @endif
                </small>
              </div>
              <a class="adm-btn adm-btn-ghost adm-btn-sm" href="{{ route('admin.aqwa.presensi.index', ['q' => $row->user?->id]) }}">
                Detail
              </a>
            </div>
          @endforeach
        </div>
      @else
        <div class="aq-empty">
          <i class="fa-solid fa-person-walking-arrow-right"></i>
          <h4>Belum ada yang di dalam</h4>
          <p>Belum ada member yang check-in hari ini.</p>
        </div>
      @endif
    </div>

    {{-- ORDER TERBARU --}}
    <div class="adm-card">
      <div class="adm-card-head">
        <h3>Pesanan terbaru</h3>
        <a class="adm-btn adm-btn-ghost adm-btn-sm" href="{{ route('admin.aqwa.order.index') }}">Semua</a>
      </div>

      @if ($orderTerbaru->count())
        <div class="aq-table-wrap">
          <table class="aq-table">
            <thead>
              <tr>
                <th>Referensi</th>
                <th>Member</th>
                <th>Paket</th>
                <th>Total</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($orderTerbaru as $order)
                <tr>
                  <td class="strong">
                    <a href="{{ route('admin.aqwa.order.show', $order->id) }}">{{ $order->reference }}</a>
                  </td>
                  <td>{{ $order->user?->name ?? '—' }}</td>
                  <td>{{ $order->plan?->name ?? '—' }}</td>
                  <td class="num">Rp {{ number_format($order->total, 0, ',', '.') }}</td>
                  <td>
                    <span class="aq-badge {{ $order->status === 'paid' ? 'aq-badge-ok' : ($order->status === 'unpaid' ? 'aq-badge-warn' : 'aq-badge-muted') }}">
                      {{ $order->status_label }}
                    </span>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @else
        <div class="aq-empty">
          <i class="fa-solid fa-receipt"></i>
          <h4>Belum ada pesanan</h4>
          <p>Pesanan baru akan muncul di sini.</p>
        </div>
      @endif
    </div>
  </div>

  <div>
    {{-- AKAN BERAKHIR --}}
    <div class="adm-card" style="margin-bottom:16px">
      <div class="adm-card-head">
        <h3>Akan berakhir</h3>
        <small>7 hari ke depan</small>
      </div>

      @if ($akanBerakhir->count())
        <div class="aq-sessions">
          @foreach ($akanBerakhir as $m)
            <div class="aq-session">
              <span class="aq-session-no">{{ $m->user?->initials ?? '?' }}</span>
              <div class="aq-session-body">
                <strong>{{ $m->user?->name ?? '—' }}</strong>
                <small>
                  {{ $m->plan?->name ?? '—' }}
                  &middot; sisa {{ $m->days_left }} hari
                </small>
              </div>
              <span class="aq-badge {{ $m->days_left <= 2 ? 'aq-badge-danger' : 'aq-badge-warn' }}">
                {{ $m->ends_at->format('d M') }}
              </span>
            </div>
          @endforeach
        </div>
      @else
        <div class="aq-empty">
          <i class="fa-solid fa-calendar-check"></i>
          <h4>Tidak ada</h4>
          <p>Tidak ada membership yang berakhir minggu ini.</p>
        </div>
      @endif
    </div>

    {{-- DISTRIBUSI PAKET --}}
    <div class="adm-card">
      <div class="adm-card-head">
        <h3>Distribusi paket</h3>
        <small>Member aktif</small>
      </div>

      @if ($distribusiPaket->count())
        @php $totalDist = max(1, $distribusiPaket->sum('jumlah')); @endphp
        <div class="aq-dist">
          @foreach ($distribusiPaket as $row)
            <div class="aq-dist-row">
              <div class="aq-dist-head">
                <span>{{ $row->plan?->name ?? 'Paket terhapus' }}</span>
                <strong>{{ $row->jumlah }}</strong>
              </div>
              <div class="aq-dist-bar">
                <span style="width:{{ round($row->jumlah / $totalDist * 100) }}%"></span>
              </div>
            </div>
          @endforeach
        </div>
      @else
        <div class="aq-empty">
          <i class="fa-solid fa-chart-pie"></i>
          <h4>Belum ada data</h4>
          <p>Belum ada member aktif.</p>
        </div>
      @endif
    </div>
  </div>
</div>

@endsection

@push('styles')
<style>
  .aq-chart {
    display: flex;
    align-items: flex-end;
    gap: 6px;
    height: 150px;
    padding-top: 8px;
  }
  .aq-chart-col {
    flex: 1 1 0;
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
    max-width: 22px;
    border-radius: 6px 6px 3px 3px;
    background: linear-gradient(180deg, #5b68e8, #3d47b8);
    transition: height .3s ease;
  }
  .aq-chart-bar.is-checkin { background: linear-gradient(180deg, #fdcf0a, #e0b400); }
  .aq-chart-label {
    font-size: 9px;
    color: var(--muted);
    white-space: nowrap;
    transform: rotate(-45deg);
    transform-origin: center;
  }
  .aq-chart-legend {
    margin-top: 10px;
    display: flex;
    gap: 14px;
    font-size: 11.5px;
    color: var(--muted);
  }
  .aq-dot {
    display: inline-block;
    width: 8px; height: 8px;
    border-radius: 50%;
    margin-right: 5px;
  }
  .aq-dot.is-checkin { background: #fdcf0a; }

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
    .adm-grid-2 { grid-template-columns: 1fr !important; }
  }
</style>
@endpush
