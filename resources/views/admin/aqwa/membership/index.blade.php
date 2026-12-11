@extends('admin.aqwa.layouts.app')

@section('title', 'Membership AQWA')
@section('crumb', 'Operasional')
@section('heading', 'Membership')

@section('content')

<div class="aq-stats">
  <div class="aq-stat is-dark">
    <div class="aq-stat-label">Aktif</div>
    <div class="aq-stat-value">{{ number_format($hitung['active'], 0, ',', '.') }}</div>
    <div class="aq-stat-sub">berlaku hari ini</div>
  </div>
  <div class="aq-stat">
    <div class="aq-stat-label">Akan datang</div>
    <div class="aq-stat-value">{{ number_format($hitung['upcoming'], 0, ',', '.') }}</div>
    <div class="aq-stat-sub">belum mulai</div>
  </div>
  <div class="aq-stat">
    <div class="aq-stat-label">Kadaluwarsa</div>
    <div class="aq-stat-value">{{ number_format($hitung['expired'], 0, ',', '.') }}</div>
    <div class="aq-stat-sub">sudah berakhir</div>
  </div>
  <div class="aq-stat is-yellow">
    <div class="aq-stat-label">Total</div>
    <div class="aq-stat-value">{{ number_format($hitung['all'], 0, ',', '.') }}</div>
    <div class="aq-stat-sub">semua membership</div>
  </div>
</div>

<div class="adm-card">
  <div class="adm-card-head">
    <h3>Daftar Membership</h3>
    <small>{{ $memberships->total() }} data</small>
  </div>

  <form method="GET" action="{{ route('admin.aqwa.membership.index') }}" class="aq-filters">
    <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama, email, HP, atau kode member">
    <select name="status">
      <option value="active" @selected($status === 'active')>Aktif</option>
      <option value="upcoming" @selected($status === 'upcoming')>Akan datang</option>
      <option value="expired" @selected($status === 'expired')>Kadaluwarsa</option>
      <option value="all" @selected($status === 'all')>Semua</option>
    </select>
    <select name="plan">
      <option value="">Semua paket</option>
      @foreach ($plans as $plan)
        <option value="{{ $plan->id }}" @selected(request('plan') == $plan->id)>{{ $plan->name }}</option>
      @endforeach
    </select>
    <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm">
      <i class="fa-solid fa-filter"></i> Filter
    </button>
    @if (request()->hasAny(['q', 'status', 'plan']))
      <a class="adm-btn adm-btn-ghost adm-btn-sm" href="{{ route('admin.aqwa.membership.index') }}">Reset</a>
    @endif
  </form>

  @if ($memberships->count())
    <div class="aq-table-wrap">
      <table class="aq-table">
        <thead>
          <tr>
            <th>Member</th>
            <th>Kode</th>
            <th>Paket</th>
            <th>Mulai</th>
            <th>Berakhir</th>
            <th>Sisa</th>
            <th>Status</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($memberships as $m)
            <tr>
              <td class="strong">
                {{ $m->user?->name ?? '—' }}
                <div style="font-size:11px;color:var(--muted);font-weight:500">{{ $m->user?->gender_label }}</div>
              </td>
              <td class="num">{{ $m->member_code }}</td>
              <td>{{ $m->plan?->name ?? '—' }}</td>
              <td class="num">{{ $m->starts_at->format('d M Y') }}</td>
              <td class="num">{{ $m->ends_at->format('d M Y') }}</td>
              <td class="num">{{ $m->days_left }} hari</td>
              <td>
                <span class="aq-badge {{ $m->is_active ? 'aq-badge-ok' : ($m->status === 'active' ? 'aq-badge-danger' : 'aq-badge-muted') }}">
                  {{ $m->status_label }}
                </span>
              </td>
              <td>
                <a class="adm-btn adm-btn-ghost adm-btn-sm" href="{{ route('admin.aqwa.membership.show', $m->id) }}">Detail</a>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>

    <div style="margin-top:14px">{{ $memberships->links() }}</div>
  @else
    <div class="aq-empty">
      <i class="fa-solid fa-id-card"></i>
      <h4>Belum ada membership</h4>
      <p>Tidak ada data yang cocok dengan filter.</p>
    </div>
  @endif
</div>

@endsection
