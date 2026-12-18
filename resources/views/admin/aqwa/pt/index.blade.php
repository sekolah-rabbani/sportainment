@extends('admin.aqwa.layouts.app')

@section('title', 'Paket Personal Trainer')
@section('crumb', 'Pelanggan')
@section('heading', 'Paket Personal Trainer')

@section('content')

<div class="aq-stats">
  <div class="aq-stat is-yellow">
    <div class="aq-stat-label">Menunggu PT</div>
    <div class="aq-stat-value">{{ $stats['pending'] }}</div>
  </div>
  <div class="aq-stat is-dark">
    <div class="aq-stat-label">Aktif</div>
    <div class="aq-stat-value">{{ $stats['active'] }}</div>
  </div>
  <div class="aq-stat">
    <div class="aq-stat-label">Selesai</div>
    <div class="aq-stat-value">{{ $stats['completed'] }}</div>
  </div>
  <div class="aq-stat">
    <div class="aq-stat-label">Kadaluwarsa</div>
    <div class="aq-stat-value">{{ $stats['expired'] }}</div>
  </div>
</div>

<div class="adm-card">
  <div class="adm-card-head">
    <h3>Paket PT Member</h3>
  </div>

  <form method="GET" action="{{ route('admin.aqwa.pt.index') }}" class="aq-filters">
    <input type="search" name="q" value="{{ $search }}" placeholder="Cari nama / HP / kode member">
    <select name="status">
      <option value="active" @selected($status === 'active')>Aktif & menunggu</option>
      <option value="pending" @selected($status === 'pending')>Menunggu PT</option>
      <option value="done" @selected($status === 'done')>Selesai / kadaluwarsa</option>
      <option value="all" @selected($status === 'all')>Semua</option>
    </select>
    <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm">Cari</button>
    <a class="adm-btn adm-btn-ghost adm-btn-sm" href="{{ route('admin.aqwa.pt.index') }}">Reset</a>
  </form>

  @if ($items->count())
    <div class="aq-table-wrap">
      <table class="aq-table">
        <thead>
          <tr>
            <th>Member</th>
            <th>Paket</th>
            <th>Sesi</th>
            <th>Masa berlaku</th>
            <th>PT</th>
            <th>Status</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($items as $item)
            <tr>
              <td>
                <div class="strong">{{ $item->user?->name ?? '-' }}</div>
                <div style="font-size:11px;color:var(--muted)">
                  {{ $item->user?->phone ?? '' }}
                  @if ($item->user?->member_code)
                    &middot; {{ $item->user->member_code }}
                  @endif
                </div>
              </td>
              <td>{{ $item->package_name }}</td>
              <td class="num">{{ $item->used_sessions }} / {{ $item->total_sessions }}</td>
              <td class="num">
                {{ $item->starts_at?->format('d M Y') }} – {{ $item->expires_at?->format('d M Y') }}
                @if ($item->status === 'active' && ! $item->is_expired)
                  <div style="font-size:11px;color:var(--muted)">{{ $item->days_left }} hari lagi</div>
                @endif
              </td>
              <td>
                @if ($item->trainer)
                  {{ $item->trainer->name }}
                @else
                  <span class="aq-badge aq-badge-warn">Belum di-assign</span>
                @endif
              </td>
              <td>
                <span class="aq-badge aq-badge-{{ $item->status_badge }}">{{ $item->status_label }}</span>
              </td>
              <td>
                <a class="adm-btn adm-btn-ghost adm-btn-sm" href="{{ route('admin.aqwa.pt.show', $item->id) }}">Kelola</a>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>

    <div style="margin-top:14px">{{ $items->links() }}</div>
  @else
    <div class="aq-empty">
      <i class="fa-solid fa-user-tie"></i>
      <h4>Belum ada paket PT</h4>
      <p>Paket PT muncul otomatis setelah pembayaran order yang menyertakan PT diverifikasi.</p>
    </div>
  @endif
</div>

@endsection
