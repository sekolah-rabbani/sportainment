@extends('admin.aqwa.layouts.app')

@section('title', 'Hero & Banner AQWA')
@section('crumb', 'Konten')
@section('heading', 'Hero & Banner')

@section('content')

<div class="adm-card">
  <div class="adm-card-head">
    <h3>Slide Hero</h3>
    <button class="adm-btn adm-btn-primary adm-btn-sm" type="button" data-modal-open="modalHeroBaru">
      <i class="fa-solid fa-plus"></i> Slide baru
    </button>
  </div>

  @if ($items->count())
    <div class="aq-grid">
      @foreach ($items as $item)
        <div class="aq-tile">
          @if ($item->image || $item->image_url)
            <img src="{{ $item->image_url ?: \App\Http\Controllers\Admin\Aqwa\ContentController::imageUrl($item->image) }}" alt="{{ $item->image_alt ?? $item->title }}"
                 style="width:100%;height:130px;object-fit:cover;border-radius:10px;margin-bottom:10px">
          @else
            <div style="width:100%;height:130px;border-radius:10px;background:rgba(39,58,87,.08);display:grid;place-items:center;margin-bottom:10px">
              <i class="fa-solid fa-image" style="font-size:24px;color:var(--line-strong)"></i>
            </div>
          @endif

          <h4>{{ $item->title ?: ($item->heading_line_1 ?: 'Slide #'.$item->id) }}</h4>
          @if ($item->eyebrow)
            <p style="font-size:11px;text-transform:uppercase;letter-spacing:.1em;font-weight:800">{{ $item->eyebrow }}</p>
          @endif
          @if ($item->blurb)
            <p>{{ \Illuminate\Support\Str::limit($item->blurb, 90) }}</p>
          @endif

          <div style="margin-top:8px">
            <span class="aq-badge {{ $item->is_active ? 'aq-badge-ok' : 'aq-badge-muted' }}">
              {{ $item->is_active ? 'Tampil' : 'Disembunyikan' }}
            </span>
            <span class="aq-badge aq-badge-navy">{{ $item->type }}</span>
          </div>

          <div class="aq-tile-foot">
            <button class="adm-btn adm-btn-ghost adm-btn-sm" type="button" data-modal-open="modalHeroEdit{{ $item->id }}">Edit</button>
            <form method="POST" action="{{ route('admin.aqwa.content.hero.destroy', $item->id) }}"
                  data-confirm="Hapus slide ini?">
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
      <i class="fa-solid fa-images"></i>
      <h4>Belum ada slide</h4>
      <p>Tambahkan foto hero atau banner untuk halaman publik.</p>
    </div>
  @endif
</div>

<div class="adm-modal" id="modalHeroBaru">
  <div class="adm-modal-backdrop" data-modal-close></div>
  <div class="adm-modal-panel">
    <button class="adm-modal-close" type="button" data-modal-close>&times;</button>
    <h3>Slide baru</h3>

    <form method="POST" action="{{ route('admin.aqwa.content.hero.store') }}" enctype="multipart/form-data">
      @csrf
      @include('admin.aqwa.content._hero-form', ['item' => null])
    </form>
  </div>
</div>

@foreach ($items as $item)
  <div class="adm-modal" id="modalHeroEdit{{ $item->id }}">
    <div class="adm-modal-backdrop" data-modal-close></div>
    <div class="adm-modal-panel">
      <button class="adm-modal-close" type="button" data-modal-close>&times;</button>
      <h3>Edit slide</h3>

      <form method="POST" action="{{ route('admin.aqwa.content.hero.update', $item->id) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('admin.aqwa.content._hero-form', ['item' => $item])
      </form>
    </div>
  </div>
@endforeach

@endsection
