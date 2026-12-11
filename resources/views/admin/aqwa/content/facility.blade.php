@extends('admin.aqwa.layouts.app')

@section('title', 'Fasilitas AQWA')
@section('crumb', 'Konten')
@section('heading', 'Fasilitas')

@section('content')

<div class="adm-card">
  <div class="adm-card-head">
    <h3>Fasilitas Gym</h3>
    <button class="adm-btn adm-btn-primary adm-btn-sm" type="button" data-modal-open="modalFacilityBaru">
      <i class="fa-solid fa-plus"></i> Fasilitas baru
    </button>
  </div>

  @if ($items->count())
    <div class="aq-grid">
      @foreach ($items as $item)
        <div class="aq-tile">
          @if ($item->image)
            <img src="{{ \App\Http\Controllers\Admin\Aqwa\ContentController::imageUrl($item->image) }}" alt="{{ $item->image_alt ?? $item->label }}"
                 style="width:100%;height:130px;object-fit:cover;border-radius:10px;margin-bottom:10px">
          @else
            <div style="width:100%;height:130px;border-radius:10px;background:rgba(39,58,87,.08);display:grid;place-items:center;margin-bottom:10px">
              <i class="fa-solid fa-image" style="font-size:24px;color:var(--line-strong)"></i>
            </div>
          @endif

          <h4>{{ $item->label }}</h4>
          @if ($item->caption)
            <p>{{ $item->caption }}</p>
          @endif

          <div style="margin-top:8px">
            <span class="aq-badge {{ $item->is_active ? 'aq-badge-ok' : 'aq-badge-muted' }}">
              {{ $item->is_active ? 'Tampil' : 'Disembunyikan' }}
            </span>
            <span class="aq-badge aq-badge-muted">Urutan {{ $item->sort_order }}</span>
          </div>

          <div class="aq-tile-foot">
            <button class="adm-btn adm-btn-ghost adm-btn-sm" type="button" data-modal-open="modalFacilityEdit{{ $item->id }}">
              Edit
            </button>
            <form method="POST" action="{{ route('admin.aqwa.content.facility.destroy', $item->id) }}"
                  data-confirm="Hapus fasilitas {{ $item->label }}?">
              @csrf
              @method('DELETE')
              <button class="adm-btn adm-btn-ghost adm-btn-sm" type="submit" style="color:var(--danger)">Hapus</button>
            </form>
          </div>
        </div>
      @endforeach
    </div>
  @else
    <div class="aq-empty">
      <i class="fa-solid fa-dumbbell"></i>
      <h4>Belum ada fasilitas</h4>
      <p>Tambahkan fasilitas yang tampil di halaman publik AQWA.</p>
    </div>
  @endif
</div>

{{-- MODAL BARU --}}
<div class="adm-modal" id="modalFacilityBaru">
  <div class="adm-modal-backdrop" data-modal-close></div>
  <div class="adm-modal-panel">
    <button class="adm-modal-close" type="button" data-modal-close>&times;</button>
    <h3>Fasilitas baru</h3>

    <form method="POST" action="{{ route('admin.aqwa.content.facility.store') }}" enctype="multipart/form-data">
      @csrf
      @include('admin.aqwa.content._facility-form', ['item' => null])
    </form>
  </div>
</div>

@foreach ($items as $item)
  <div class="adm-modal" id="modalFacilityEdit{{ $item->id }}">
    <div class="adm-modal-backdrop" data-modal-close></div>
    <div class="adm-modal-panel">
      <button class="adm-modal-close" type="button" data-modal-close>&times;</button>
      <h3>Edit {{ $item->label }}</h3>

      <form method="POST" action="{{ route('admin.aqwa.content.facility.update', $item->id) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('admin.aqwa.content._facility-form', ['item' => $item])
      </form>
    </div>
  </div>
@endforeach

@endsection
