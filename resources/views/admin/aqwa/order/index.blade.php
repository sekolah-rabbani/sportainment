@extends('admin.aqwa.layouts.app')

@section('title', 'Pesanan AQWA')
@section('crumb', 'Operasional')
@section('heading', 'Pesanan & Pembayaran')

@section('content')

@if ($menungguVerifikasi > 0)
  <div class="adm-alert adm-alert-warning" style="margin-bottom:16px">
    <i class="fa-solid fa-triangle-exclamation"></i>
    <span><strong>{{ $menungguVerifikasi }}</strong> pembayaran menunggu verifikasi.</span>
  </div>
@endif

@php
  $totalUnpaid = $hitung['unpaid'];
  $belumKonfirmasi = max(0, $totalUnpaid - $menungguVerifikasi);
@endphp

@if ($totalUnpaid > 0)
  <div class="adm-alert adm-alert-info" style="margin-bottom:16px">
    <i class="fa-solid fa-circle-info"></i>
    <span>
      <strong>{{ $totalUnpaid }}</strong> pesanan belum bayar:
      <strong>{{ $menungguVerifikasi }}</strong> perlu tindakan admin,
      <strong>{{ $belumKonfirmasi }}</strong> menunggu konfirmasi member.
      Angka di sidebar menampilkan <strong>{{ $totalUnpaid }}/{{ $menungguVerifikasi }}</strong>
      (total belum bayar / perlu tindakan).
    </span>
  </div>
@endif

<div class="aq-stats">
  <div class="aq-stat is-dark">
    <div class="aq-stat-label">Total pesanan</div>
    <div class="aq-stat-value">{{ number_format($hitung['all'], 0, ',', '.') }}</div>
  </div>
  <div class="aq-stat is-yellow">
    <div class="aq-stat-label">Belum bayar</div>
    <div class="aq-stat-value">{{ number_format($hitung['unpaid'], 0, ',', '.') }}</div>
  </div>
  <div class="aq-stat">
    <div class="aq-stat-label">Lunas</div>
    <div class="aq-stat-value">{{ number_format($hitung['paid'], 0, ',', '.') }}</div>
  </div>
  <div class="aq-stat">
    <div class="aq-stat-label">Kedaluwarsa</div>
    <div class="aq-stat-value">{{ number_format($hitung['expired'], 0, ',', '.') }}</div>
  </div>
  <div class="aq-stat">
    <div class="aq-stat-label">Ditolak</div>
    <div class="aq-stat-value">{{ number_format($hitung['failed'], 0, ',', '.') }}</div>
  </div>
</div>

<div class="adm-card">
  <div class="adm-card-head">
    <h3>Daftar Pesanan</h3>
    <small>{{ $orders->total() }} data</small>
  </div>

  <form method="GET" action="{{ route('admin.aqwa.order.index') }}" class="aq-filters">
    <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari referensi, kode tiket, nama, HP, email">
    <select name="status">
      <option value="all" @selected($status === 'all')>Semua status</option>
      <option value="unpaid" @selected($status === 'unpaid')>Belum bayar</option>
      <option value="paid" @selected($status === 'paid')>Lunas</option>
      <option value="expired" @selected($status === 'expired')>Kedaluwarsa</option>
      <option value="failed" @selected($status === 'failed')>Ditolak</option>
    </select>
    <select name="payment">
      <option value="">Semua metode</option>
      <option value="cash" @selected(request('payment') === 'cash')>Bayar di tempat</option>
      <option value="manual" @selected(request('payment') === 'manual')>Transfer manual</option>
      <option value="tripay" @selected(request('payment') === 'tripay')>Tripay</option>
    </select>
    <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm">
      <i class="fa-solid fa-filter"></i> Filter
    </button>
    @if (request()->hasAny(['q', 'status', 'payment']))
      <a class="adm-btn adm-btn-ghost adm-btn-sm" href="{{ route('admin.aqwa.order.index') }}">Reset</a>
    @endif
  </form>

  @if ($orders->count())
    <div class="aq-table-wrap">
      <table class="aq-table">
        <thead>
          <tr>
            <th>Referensi</th>
            <th>Member</th>
            <th>Paket</th>
            <th>Total</th>
            <th>Metode</th>
            <th>Tanggal</th>
            <th>Status</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($orders as $order)
            <tr>
              <td class="strong">
                {{ $order->reference }}
                @if ($order->checkin_code)
                  <div style="font-size:11px;color:var(--muted);font-weight:500">{{ $order->checkin_code }}</div>
                @endif
              </td>
              <td>
                {{ $order->user?->name ?? '—' }}
                <div style="font-size:11px;color:var(--muted)">{{ $order->user?->phone ?? $order->user?->email }}</div>
              </td>
              <td>{{ $order->plan?->name ?? '—' }}</td>
              <td class="num">Rp {{ number_format($order->total, 0, ',', '.') }}</td>
              <td>
                <span class="aq-badge aq-badge-muted">{{ $order->payment_type_label }}</span>
                @if ($order->payment_method_code)
                  <div style="font-size:11px;color:var(--muted);margin-top:3px">
                    {{ $order->payment_method_detail?->name ?? $order->payment_method_code }}
                  </div>
                @endif
              </td>
              <td class="num">{{ $order->created_at?->format('d M Y H:i') }}</td>
              <td>
                <span class="aq-badge {{ $order->status === 'paid' ? 'aq-badge-ok' : ($order->status === 'unpaid' ? 'aq-badge-warn' : 'aq-badge-danger') }}">
                  {{ $order->status_label }}
                </span>
              </td>
              <td>
                <a class="adm-btn adm-btn-ghost adm-btn-sm" href="{{ route('admin.aqwa.order.show', $order->id) }}">Detail</a>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>

    <div style="margin-top:14px">{{ $orders->links() }}</div>
  @else
    <div class="aq-empty">
      <i class="fa-solid fa-receipt"></i>
      <h4>Belum ada pesanan</h4>
      <p>Tidak ada data yang cocok dengan filter.</p>
    </div>
  @endif
</div>

@endsection
