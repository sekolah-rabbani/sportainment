@extends('admin.aqwa.layouts.app')

@section('title', 'Penutupan Gym AQWA')
@section('crumb', 'Konten')
@section('heading', 'Penutupan Gym')

@section('content')

<div class="aq-stats">
  <div class="aq-stat is-dark">
    <div class="aq-stat-label">Akan datang</div>
    <div class="aq-stat-value">{{ $stats['upcoming'] }}</div>
  </div>
  <div class="aq-stat is-yellow">
    <div class="aq-stat-label">Berlangsung hari ini</div>
    <div class="aq-stat-value">{{ $stats['ongoing'] }}</div>
  </div>
  <div class="aq-stat">
    <div class="aq-stat-label">Total tercatat</div>
    <div class="aq-stat-value">{{ $stats['total'] }}</div>
  </div>
</div>

<div class="adm-card">
  <div class="adm-card-head">
    <h3>Jadwal Tutup</h3>
    <button class="adm-btn adm-btn-primary adm-btn-sm" type="button" data-modal-open="modalClosureBaru">
      <i class="fa-solid fa-plus"></i> Penutupan baru
    </button>
  </div>

  <form method="GET" action="{{ route('admin.aqwa.closure.index') }}" class="aq-filters">
    <select name="filter" onchange="this.form.submit()">
      @foreach (['upcoming' => 'Akan datang', 'past' => 'Sudah lewat', 'all' => 'Semua'] as $key => $label)
        <option value="{{ $key }}" @selected($filter === $key)>{{ $label }}</option>
      @endforeach
    </select>
    <noscript><button type="submit" class="adm-btn adm-btn-primary adm-btn-sm">Terapkan</button></noscript>
  </form>

  @if ($items->count())
    <div class="aq-table-wrap">
      <table class="aq-table">
        <thead>
          <tr>
            <th>Judul</th>
            <th>Jenis</th>
            <th>Tanggal</th>
            <th>Jam</th>
            <th>Status</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($items as $item)
            <tr>
              <td>
                <div class="strong">{{ $item->title }}</div>
                @if ($item->description)
                  <div style="font-size:11.5px;color:var(--muted);margin-top:2px">{{ \Illuminate\Support\Str::limit($item->description, 70) }}</div>
                @endif
              </td>
              <td>
                <span class="aq-badge aq-badge-muted">{{ $item->type_label }}</span>
              </td>
              <td class="num">{{ $item->date_range_label }}</td>
              <td class="num">
                @if ($item->is_all_day)
                  <span class="aq-badge aq-badge-warn">Tutup penuh</span>
                @else
                  {{ $item->time_range_label }}
                @endif
              </td>
              <td>
                <span class="aq-badge {{ $item->is_active ? 'aq-badge-ok' : 'aq-badge-muted' }}">
                  {{ $item->is_active ? 'Aktif' : 'Nonaktif' }}
                </span>
              </td>
              <td style="white-space:nowrap">
                <button class="adm-btn adm-btn-ghost adm-btn-sm" type="button" data-modal-open="modalClosureEdit{{ $item->id }}">Edit</button>
                <form method="POST" action="{{ route('admin.aqwa.closure.destroy', $item->id) }}" style="display:inline"
                      data-confirm="Hapus penutupan {{ $item->title }}?">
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

    <div style="margin-top:14px">{{ $items->links() }}</div>
  @else
    <div class="aq-empty">
      <i class="fa-solid fa-calendar-xmark"></i>
      <h4>Belum ada penutupan</h4>
      <p>Tambahkan libur nasional, jadwal cleaning, atau acara internal yang menutup gym.</p>
    </div>
  @endif
</div>

<div class="adm-modal" id="modalClosureBaru">
  <div class="adm-modal-backdrop" data-modal-close></div>
  <div class="adm-modal-panel">
    <button class="adm-modal-close" type="button" data-modal-close>&times;</button>
    <h3>Penutupan baru</h3>

    <form method="POST" action="{{ route('admin.aqwa.closure.store') }}">
      @csrf
      @include('admin.aqwa.closure._form', ['item' => null, 'typeOptions' => $typeOptions])
    </form>
  </div>
</div>

@foreach ($items as $item)
  <div class="adm-modal" id="modalClosureEdit{{ $item->id }}">
    <div class="adm-modal-backdrop" data-modal-close></div>
    <div class="adm-modal-panel">
      <button class="adm-modal-close" type="button" data-modal-close>&times;</button>
      <h3>Edit {{ $item->title }}</h3>

      <form method="POST" action="{{ route('admin.aqwa.closure.update', $item->id) }}">
        @csrf
        @method('PUT')
        @include('admin.aqwa.closure._form', ['item' => $item, 'typeOptions' => $typeOptions])
      </form>
    </div>
  </div>
@endforeach

@endsection
