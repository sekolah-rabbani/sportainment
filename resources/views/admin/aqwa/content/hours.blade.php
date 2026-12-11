@extends('admin.aqwa.layouts.app')

@section('title', 'Jam Operasional AQWA')
@section('crumb', 'Konten')
@section('heading', 'Jam Operasional')

@section('content')

<div class="adm-card">
  <div class="adm-card-head">
    <h3>Jam Operasional</h3>
    <button class="adm-btn adm-btn-primary adm-btn-sm" type="button" data-modal-open="modalHoursBaru">
      <i class="fa-solid fa-plus"></i> Baris baru
    </button>
  </div>

  @if ($items->count())
    <div class="aq-table-wrap">
      <table class="aq-table">
        <thead>
          <tr>
            <th>Label</th>
            <th>Jam</th>
            <th>Hari</th>
            <th>Status</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($items as $item)
            <tr>
              <td class="strong">{{ $item->label }}</td>
              <td class="num">{{ $item->range_label }}</td>
              <td>
                @if (is_array($item->days) && count($item->days))
                  @php
                    $dayNames = [0 => 'Senin', 1 => 'Selasa', 2 => 'Rabu', 3 => 'Kamis', 4 => 'Jumat', 5 => 'Sabtu', 6 => 'Minggu'];
                    $labels = array_map(fn ($d) => $dayNames[(int) $d] ?? $d, $item->days);
                  @endphp
                  {{ implode(', ', $labels) }}
                @else
                  <span style="color:var(--muted)">—</span>
                @endif
              </td>
              <td>
                <span class="aq-badge {{ $item->is_active ? 'aq-badge-ok' : 'aq-badge-muted' }}">
                  {{ $item->is_active ? 'Tampil' : 'Disembunyikan' }}
                </span>
              </td>
              <td style="white-space:nowrap">
                <button class="adm-btn adm-btn-ghost adm-btn-sm" type="button" data-modal-open="modalHoursEdit{{ $item->id }}">Edit</button>
                <form method="POST" action="{{ route('admin.aqwa.content.hours.destroy', $item->id) }}" style="display:inline"
                      data-confirm="Hapus baris jam ini?">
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
      <i class="fa-solid fa-clock"></i>
      <h4>Belum ada jam operasional</h4>
      <p>Tambahkan jadwal buka gym.</p>
    </div>
  @endif
</div>

<div class="adm-modal" id="modalHoursBaru">
  <div class="adm-modal-backdrop" data-modal-close></div>
  <div class="adm-modal-panel">
    <button class="adm-modal-close" type="button" data-modal-close>&times;</button>
    <h3>Jam operasional baru</h3>

    <form method="POST" action="{{ route('admin.aqwa.content.hours.store') }}">
      @csrf
      @include('admin.aqwa.content._hours-form', ['item' => null])
    </form>
  </div>
</div>

@foreach ($items as $item)
  <div class="adm-modal" id="modalHoursEdit{{ $item->id }}">
    <div class="adm-modal-backdrop" data-modal-close></div>
    <div class="adm-modal-panel">
      <button class="adm-modal-close" type="button" data-modal-close>&times;</button>
      <h3>Edit {{ $item->label }}</h3>

      <form method="POST" action="{{ route('admin.aqwa.content.hours.update', $item->id) }}">
        @csrf
        @method('PUT')
        @include('admin.aqwa.content._hours-form', ['item' => $item])
      </form>
    </div>
  </div>
@endforeach

@endsection
