@extends('admin.aqwa.layouts.app')

@section('title', 'Personal Trainer AQWA')
@section('crumb', 'Pelanggan')
@section('heading', 'Personal Trainer')

@section('content')

<div class="aq-stats">
  <div class="aq-stat is-dark">
    <div class="aq-stat-label">Total PT</div>
    <div class="aq-stat-value">{{ $stats['total'] }}</div>
  </div>
  <div class="aq-stat">
    <div class="aq-stat-label">Laki-laki</div>
    <div class="aq-stat-value">{{ $stats['ikhwan'] }}</div>
  </div>
  <div class="aq-stat">
    <div class="aq-stat-label">Perempuan</div>
    <div class="aq-stat-value">{{ $stats['akhwat'] }}</div>
  </div>
  <div class="aq-stat is-yellow">
    <div class="aq-stat-label">Aktif</div>
    <div class="aq-stat-value">{{ $stats['active'] }}</div>
  </div>
</div>

<div class="adm-card">
  <div class="adm-card-head">
    <h3>Daftar Personal Trainer</h3>
    <button class="adm-btn adm-btn-primary adm-btn-sm" type="button" data-modal-open="modalTrainerBaru">
      <i class="fa-solid fa-plus"></i> PT baru
    </button>
  </div>

  <form method="GET" action="{{ route('admin.aqwa.trainer.index') }}" class="aq-filters">
    <select name="gender" onchange="this.form.submit()">
      <option value="">Semua gender</option>
      <option value="ikhwan" @selected($gender === 'ikhwan')>Laki-laki</option>
      <option value="akhwat" @selected($gender === 'akhwat')>Perempuan</option>
    </select>
    <select name="status" onchange="this.form.submit()">
      <option value="">Semua status</option>
      <option value="active" @selected($status === 'active')>Aktif</option>
      <option value="inactive" @selected($status === 'inactive')>Nonaktif</option>
    </select>
    <noscript><button type="submit" class="adm-btn adm-btn-primary adm-btn-sm">Terapkan</button></noscript>
  </form>

  @if ($items->count())
    <div class="aq-table-wrap">
      <table class="aq-table">
        <thead>
          <tr>
            <th>PT</th>
            <th>Gender</th>
            <th>Kontak</th>
            <th>Member aktif</th>
            <th>Status</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($items as $item)
            <tr>
              <td>
                <div style="display:flex;align-items:center;gap:10px">
                  @if ($item->photo_src)
                    <img src="{{ $item->photo_src }}" alt="{{ $item->name }}"
                         style="width:38px;height:38px;border-radius:50%;object-fit:cover;flex:0 0 auto">
                  @else
                    <span style="width:38px;height:38px;border-radius:50%;display:grid;place-items:center;background:rgba(39,58,87,.1);font-size:12px;font-weight:800;color:var(--muted);flex:0 0 auto">
                      {{ $item->initials }}
                    </span>
                  @endif
                  <div>
                    <div class="strong">{{ $item->name }}</div>
                    @if ($item->specialization)
                      <div style="font-size:11.5px;color:var(--muted)">{{ $item->specialization }}</div>
                    @endif
                  </div>
                </div>
              </td>
              <td>
                <span class="aq-badge aq-badge-muted">{{ $item->gender_label }}</span>
              </td>
              <td class="num">
                {{ $item->whatsapp ?? '-' }}
                @if ($item->email)
                  <div style="font-size:11px;color:var(--muted)">{{ $item->email }}</div>
                @endif
              </td>
              <td class="num">{{ $item->active_packages_count }}</td>
              <td>
                <span class="aq-badge {{ $item->is_active ? 'aq-badge-ok' : 'aq-badge-muted' }}">
                  {{ $item->is_active ? 'Aktif' : 'Nonaktif' }}
                </span>
              </td>
              <td style="white-space:nowrap">
                <a class="adm-btn adm-btn-ghost adm-btn-sm" href="{{ route('admin.aqwa.trainer.show', $item->id) }}">Detail</a>
                <button class="adm-btn adm-btn-ghost adm-btn-sm" type="button" data-modal-open="modalTrainerEdit{{ $item->id }}">Edit</button>
                <form method="POST" action="{{ route('admin.aqwa.trainer.destroy', $item->id) }}" style="display:inline"
                      data-confirm="Hapus PT {{ $item->name }}?">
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
      <i class="fa-solid fa-user-tie"></i>
      <h4>Belum ada Personal Trainer</h4>
      <p>Tambahkan PT laki-laki dan perempuan supaya bisa di-assign ke member.</p>
    </div>
  @endif
</div>

<div class="adm-modal" id="modalTrainerBaru">
  <div class="adm-modal-backdrop" data-modal-close></div>
  <div class="adm-modal-panel">
    <button class="adm-modal-close" type="button" data-modal-close>&times;</button>
    <h3>Personal Trainer baru</h3>

    <form method="POST" action="{{ route('admin.aqwa.trainer.store') }}" enctype="multipart/form-data">
      @csrf
      @include('admin.aqwa.trainer._form', ['item' => null])
    </form>
  </div>
</div>

@foreach ($items as $item)
  <div class="adm-modal" id="modalTrainerEdit{{ $item->id }}">
    <div class="adm-modal-backdrop" data-modal-close></div>
    <div class="adm-modal-panel">
      <button class="adm-modal-close" type="button" data-modal-close>&times;</button>
      <h3>Edit {{ $item->name }}</h3>

      <form method="POST" action="{{ route('admin.aqwa.trainer.update', $item->id) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('admin.aqwa.trainer._form', ['item' => $item])
      </form>
    </div>
  </div>
@endforeach

@endsection
