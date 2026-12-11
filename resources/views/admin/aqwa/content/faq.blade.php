@extends('admin.aqwa.layouts.app')

@section('title', 'FAQ AQWA')
@section('crumb', 'Konten')
@section('heading', 'FAQ')

@section('content')

<div class="adm-card">
  <div class="adm-card-head">
    <h3>Pertanyaan Umum</h3>
    <button class="adm-btn adm-btn-primary adm-btn-sm" type="button" data-modal-open="modalFaqBaru">
      <i class="fa-solid fa-plus"></i> FAQ baru
    </button>
  </div>

  @if ($items->count())
    <div style="display:flex;flex-direction:column;gap:10px">
      @foreach ($items as $item)
        <div class="aq-tile">
          <div style="display:flex;justify-content:space-between;gap:12px;align-items:start">
            <div style="min-width:0">
              <h4>{{ $item->question }}</h4>
              <p style="margin-top:6px">{{ $item->answer }}</p>
              <div style="margin-top:8px">
                <span class="aq-badge {{ $item->is_active ? 'aq-badge-ok' : 'aq-badge-muted' }}">
                  {{ $item->is_active ? 'Tampil' : 'Disembunyikan' }}
                </span>
                <span class="aq-badge aq-badge-muted">Urutan {{ $item->sort_order }}</span>
              </div>
            </div>
            <div style="display:flex;gap:6px;flex-shrink:0">
              <button class="adm-btn adm-btn-ghost adm-btn-sm" type="button" data-modal-open="modalFaqEdit{{ $item->id }}">Edit</button>
              <form method="POST" action="{{ route('admin.aqwa.content.faq.destroy', $item->id) }}"
                    data-confirm="Hapus FAQ ini?">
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
      <i class="fa-solid fa-circle-question"></i>
      <h4>Belum ada FAQ</h4>
      <p>Tambahkan pertanyaan yang sering ditanyakan member.</p>
    </div>
  @endif
</div>

<div class="adm-modal" id="modalFaqBaru">
  <div class="adm-modal-backdrop" data-modal-close></div>
  <div class="adm-modal-panel">
    <button class="adm-modal-close" type="button" data-modal-close>&times;</button>
    <h3>FAQ baru</h3>

    <form method="POST" action="{{ route('admin.aqwa.content.faq.store') }}">
      @csrf
      @include('admin.aqwa.content._faq-form', ['item' => null])
    </form>
  </div>
</div>

@foreach ($items as $item)
  <div class="adm-modal" id="modalFaqEdit{{ $item->id }}">
    <div class="adm-modal-backdrop" data-modal-close></div>
    <div class="adm-modal-panel">
      <button class="adm-modal-close" type="button" data-modal-close>&times;</button>
      <h3>Edit FAQ</h3>

      <form method="POST" action="{{ route('admin.aqwa.content.faq.update', $item->id) }}">
        @csrf
        @method('PUT')
        @include('admin.aqwa.content._faq-form', ['item' => $item])
      </form>
    </div>
  </div>
@endforeach

@endsection
