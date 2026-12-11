@extends('admin.layouts.app')

@section('title', 'Artikel')
@section('crumb', 'Konten')
@section('heading', 'Artikel')

@section('content')

<div class="adm-page-head">
    <div>
        <h2>Kelola <em>Artikel</em></h2>
        <p>Konten yang tampil di halaman publik. Gunakan foto landscape agar rapi di kartu artikel.</p>
    </div>
    <div class="adm-page-actions">
        <a class="adm-btn adm-btn-lime" href="{{ route('admin.artikel.create') }}">
            <i class="fa-solid fa-plus"></i> Tulis Artikel
        </a>
    </div>
</div>

<div class="adm-card">
    <div class="adm-card-head">
        <h3>Daftar Artikel</h3>
        <small>{{ $artikel->count() }} artikel</small>
    </div>

    @if ($artikel->count())
        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead>
                    <tr>
                        <th>Gambar</th>
                        <th>Judul</th>
                        <th>Status</th>
                        <th>Penulis</th>
                        <th>Dibuat</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($artikel as $item)
                        <tr>
                            <td>
                                @if ($item->image)
                                    <img class="thumb" src="{{ asset($item->image) }}" alt="{{ $item->judul }}">
                                @else
                                    <div class="thumb" style="display:grid;place-items:center;background:rgba(226,232,240,.8);font-size:9px;color:var(--muted)">kosong</div>
                                @endif
                            </td>
                            <td class="strong">
                                {{ $item->judul }}
                                <div style="font-size:10px;color:var(--muted);font-weight:400">
                                    {{ \Illuminate\Support\Str::limit(strip_tags($item->isi_artikel), 70) }}
                                </div>
                            </td>
                            <td>
                                @if ((int) $item->status === 1)
                                    <span class="adm-badge adm-badge-ok">Terbit</span>
                                @else
                                    <span class="adm-badge adm-badge-muted">Draft</span>
                                @endif
                            </td>
                            <td>{{ $item->upload_by ?: '—' }}</td>
                            <td style="font-size:11px;color:var(--muted)">
                                {{ $item->created_at ? $item->created_at->format('d M Y') : '—' }}
                            </td>
                            <td>
                                <div class="actions">
                                    <a class="adm-btn adm-btn-sm" href="{{ route('admin.artikel.edit', $item->id) }}">
                                        <i class="fa-solid fa-pen"></i>
                                    </a>
                                    <form method="POST" action="{{ route('admin.artikel.toggle', $item->id) }}">
                                        @csrf @method('PUT')
                                        <button class="adm-btn adm-btn-ghost adm-btn-sm" type="submit" title="Terbit / draft">
                                            <i class="fa-solid fa-power-off"></i>
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.artikel.destroy', $item->id) }}"
                                          data-confirm="Hapus artikel {{ $item->judul }}?">
                                        @csrf @method('DELETE')
                                        <button class="adm-btn adm-btn-danger adm-btn-sm" type="submit">
                                            <i class="fa-solid fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="adm-empty">
            <i class="fa-solid fa-newspaper"></i>
            <h4>Belum ada artikel</h4>
            <p>Tulis artikel pertama untuk mengisi halaman publik.</p>
        </div>
    @endif
</div>

@endsection
