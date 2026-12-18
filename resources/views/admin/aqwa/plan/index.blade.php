@extends('admin.aqwa.layouts.app')

@section('title', 'Paket & Harga AQWA')
@section('crumb', 'Penjualan')
@section('heading', 'Paket & Harga')

@section('content')

<div class="aq-stats">
  <div class="aq-stat is-dark">
    <div class="aq-stat-label">Membership Gym</div>
    <div class="aq-stat-value">{{ $stats['membership'] }}</div>
  </div>
  <div class="aq-stat">
    <div class="aq-stat-label">Per Visit</div>
    <div class="aq-stat-value">{{ $stats['visit'] }}</div>
  </div>
  <div class="aq-stat is-yellow">
    <div class="aq-stat-label">Personal Trainer</div>
    <div class="aq-stat-value">{{ $stats['pt'] }}</div>
  </div>
</div>

<div class="adm-card" style="margin-bottom:16px">
  <div class="adm-card-head">
    <h3>Daftar Paket</h3>
    <button class="adm-btn adm-btn-primary adm-btn-sm" type="button" data-modal-open="modalPlanBaru">
      <i class="fa-solid fa-plus"></i> Paket baru
    </button>
  </div>

  <form method="GET" action="{{ route('admin.aqwa.plan.index') }}" class="aq-filters">
    <select name="tipe" onchange="this.form.submit()">
      <option value="">Semua tipe</option>
      <option value="membership" @selected($type === 'membership')>Membership Gym</option>
      <option value="visit" @selected($type === 'visit')>Per Visit</option>
      <option value="pt" @selected($type === 'pt')>Personal Trainer</option>
    </select>
    <noscript><button type="submit" class="adm-btn adm-btn-primary adm-btn-sm">Terapkan</button></noscript>
  </form>

  @if ($plans->count())
    <div class="aq-table-wrap">
      <table class="aq-table">
        <thead>
          <tr>
            <th>Nama</th>
            <th>Tipe</th>
            <th>Durasi</th>
            <th>Harga</th>
            <th>Promo</th>
            <th>Status</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($plans as $plan)
            <tr>
              <td class="strong">
                {{ $plan->name }}
                <div style="font-size:11px;color:var(--muted);font-weight:500">{{ $plan->code }}</div>
              </td>
              <td>
                @php
                  $typeBadge = match ($plan->type) {
                      'pt' => ['label' => 'Personal Trainer', 'class' => 'aq-badge-purple'],
                      'visit' => ['label' => 'Per Visit', 'class' => 'aq-badge-yellow'],
                      default => ['label' => 'Membership', 'class' => 'aq-badge-navy'],
                  };
                @endphp
                <span class="aq-badge {{ $typeBadge['class'] }}">{{ $typeBadge['label'] }}</span>
              </td>
              <td>
                @if ($plan->is_pt)
                  {{ $plan->session_count }} sesi
                  <div style="font-size:11px;color:var(--muted)">maks. {{ $plan->validity_months }} bulan</div>
                @else
                  {{ $plan->duration_label }}
                @endif
              </td>
              <td class="num">
                Rp {{ number_format($plan->effective_price, 0, ',', '.') }}
                @if ($plan->is_promo_active)
                  <div style="font-size:11px;color:var(--muted);text-decoration:line-through">
                    Rp {{ number_format($plan->price, 0, ',', '.') }}
                  </div>
                @endif
              </td>
              <td>
                @if ($plan->is_promo_active)
                  <span class="aq-badge aq-badge-ok">−{{ $plan->discount_percent }}%</span>
                  @if ($plan->promo_ends_at)
                    <div style="font-size:11px;color:var(--muted);margin-top:3px">
                      s/d {{ $plan->promo_ends_at->format('d M Y') }}
                    </div>
                  @endif
                @elseif ($plan->promo_price)
                  <span class="aq-badge aq-badge-muted">Terjadwal</span>
                  @if ($plan->promo_starts_at)
                    <div style="font-size:11px;color:var(--muted);margin-top:3px">
                      mulai {{ $plan->promo_starts_at->format('d M Y') }}
                    </div>
                  @endif
                @else
                  <span style="color:var(--muted);font-size:12px">—</span>
                @endif
              </td>
              <td>
                <span class="aq-badge {{ $plan->is_active ? 'aq-badge-ok' : 'aq-badge-muted' }}">
                  {{ $plan->is_active ? 'Aktif' : 'Nonaktif' }}
                </span>
                @if ($plan->is_popular)
                  <span class="aq-badge aq-badge-yellow" style="margin-left:4px">Populer</span>
                @endif
              </td>
              <td style="white-space:nowrap">
                <button class="adm-btn adm-btn-ghost adm-btn-sm" type="button" data-modal-open="modalPlanEdit{{ $plan->id }}">
                  Edit
                </button>
                <form method="POST" action="{{ route('admin.aqwa.plan.toggle', $plan->id) }}" style="display:inline">
                  @csrf
                  @method('PUT')
                  <button class="adm-btn adm-btn-ghost adm-btn-sm" type="submit">
                    {{ $plan->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                  </button>
                </form>
                <form method="POST" action="{{ route('admin.aqwa.plan.destroy', $plan->id) }}" style="display:inline"
                      data-confirm="Hapus paket {{ $plan->name }}?">
                  @csrf
                  @method('DELETE')
                  <button class="adm-btn adm-btn-ghost adm-btn-sm" type="submit" style="color:var(--danger)">Hapus</button>
                </form>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @else
    <div class="aq-empty">
      <i class="fa-solid fa-tags"></i>
      <h4>Belum ada paket</h4>
      <p>Tambahkan paket membership atau visit.</p>
    </div>
  @endif
</div>

{{-- MODAL BARU --}}
<div class="adm-modal" id="modalPlanBaru">
  <div class="adm-modal-backdrop" data-modal-close></div>
  <div class="adm-modal-panel">
    <button class="adm-modal-close" type="button" data-modal-close>&times;</button>
    <h3>Paket baru</h3>

    <form method="POST" action="{{ route('admin.aqwa.plan.store') }}">
      @csrf
      @include('admin.aqwa.plan._form', ['plan' => null])
    </form>
  </div>
</div>

{{-- MODAL EDIT --}}
@foreach ($plans as $plan)
  <div class="adm-modal" id="modalPlanEdit{{ $plan->id }}">
    <div class="adm-modal-backdrop" data-modal-close></div>
    <div class="adm-modal-panel">
      <button class="adm-modal-close" type="button" data-modal-close>&times;</button>
      <h3>Edit {{ $plan->name }}</h3>

      <form method="POST" action="{{ route('admin.aqwa.plan.update', $plan->id) }}">
        @csrf
        @method('PUT')
        @include('admin.aqwa.plan._form', ['plan' => $plan])
      </form>
    </div>
  </div>
@endforeach

@endsection
