@extends('admin.aqwa.layouts.app')

@section('title', 'Program AQWA')
@section('crumb', 'Konten')
@section('heading', 'Program Latihan')

@section('content')

<div class="adm-card">
  <div class="adm-card-head">
    <h3>Program</h3>
    <button class="adm-btn adm-btn-primary adm-btn-sm" type="button" data-modal-open="modalProgramBaru">
      <i class="fa-solid fa-plus"></i> Program baru
    </button>
  </div>

  @if ($items->count())
    <div style="display:flex;flex-direction:column;gap:10px">
      @foreach ($items as $item)
        <div class="aq-tile">
          <div style="display:flex;justify-content:space-between;gap:12px;align-items:start">
            <div style="min-width:0;flex:1 1 auto">
              <h4>{{ $item->name }}</h4>
              @if ($item->description)
                <p style="margin-top:4px">{{ $item->description }}</p>
              @endif

              @if ($item->items->count())
                <div style="margin-top:10px;display:flex;flex-wrap:wrap;gap:6px">
                  @foreach ($item->items as $sub)
                    <span class="aq-badge aq-badge-muted">
                      {{ $sub->activity }}@if ($sub->reps) — {{ $sub->reps }}@endif
                    </span>
                  @endforeach
                </div>
              @endif

              <div style="margin-top:8px">
                <span class="aq-badge {{ $item->is_active ? 'aq-badge-ok' : 'aq-badge-muted' }}">
                  {{ $item->is_active ? 'Tampil' : 'Disembunyikan' }}
                </span>
                <span class="aq-badge aq-badge-muted">Urutan {{ $item->sort_order }}</span>
              </div>
            </div>

            <div style="display:flex;gap:6px;flex-shrink:0">
              <button class="adm-btn adm-btn-ghost adm-btn-sm" type="button" data-modal-open="modalProgramEdit{{ $item->id }}">Edit</button>
              <form method="POST" action="{{ route('admin.aqwa.content.program.destroy', $item->id) }}"
                    data-confirm="Hapus program {{ $item->name }}?">
                @csrf
                @method('DELETE')
                <button class="adm-btn adm-btn-ghost adm-btn-sm" type="submit" style="color:var(--danger)">Hapus</button>
              </form>
            </div>
          </div>
        </div>
      @endforeach
    </div>
  @else
    <div class="aq-empty">
      <i class="fa-solid fa-list-check"></i>
      <h4>Belum ada program</h4>
      <p>Tambahkan program latihan yang tampil di situs.</p>
    </div>
  @endif
</div>

<div class="adm-modal" id="modalProgramBaru">
  <div class="adm-modal-backdrop" data-modal-close></div>
  <div class="adm-modal-panel">
    <button class="adm-modal-close" type="button" data-modal-close>&times;</button>
    <h3>Program baru</h3>

    <form method="POST" action="{{ route('admin.aqwa.content.program.store') }}">
      @csrf
      @include('admin.aqwa.content._program-form', ['item' => null])
    </form>
  </div>
</div>

@foreach ($items as $item)
  <div class="adm-modal" id="modalProgramEdit{{ $item->id }}">
    <div class="adm-modal-backdrop" data-modal-close></div>
    <div class="adm-modal-panel">
      <button class="adm-modal-close" type="button" data-modal-close>&times;</button>
      <h3>Edit {{ $item->name }}</h3>

      <form method="POST" action="{{ route('admin.aqwa.content.program.update', $item->id) }}">
        @csrf
        @method('PUT')
        @include('admin.aqwa.content._program-form', ['item' => $item])
      </form>
    </div>
  </div>
@endforeach

@endsection
