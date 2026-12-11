@extends('admin.layouts.app')

@section('title', $mode === 'create' ? 'Tulis Artikel' : 'Edit Artikel')
@section('crumb', 'Artikel')
@section('heading', $mode === 'create' ? 'Tulis Artikel' : 'Edit Artikel')

@section('content')

<div class="adm-page-head">
    <div>
        <h2>{{ $mode === 'create' ? 'Artikel Baru' : \Illuminate\Support\Str::limit($artikel->judul, 40) }}</h2>
        <p>Isi artikel mendukung teks biasa. Baris baru akan dipertahankan saat ditampilkan.</p>
    </div>
    <div class="adm-page-actions">
        <a class="adm-btn adm-btn-ghost" href="{{ route('admin.artikel.index') }}">
            <i class="fa-solid fa-arrow-left"></i> Kembali
        </a>
    </div>
</div>

<form method="POST"
      action="{{ $mode === 'create' ? route('admin.artikel.store') : route('admin.artikel.update', $artikel->id) }}"
      enctype="multipart/form-data">
    @csrf
    @if ($mode === 'edit') @method('PUT') @endif

    <div class="adm-grid adm-grid-side">
        <div class="adm-card">
            <div class="adm-card-head"><h3>Konten</h3></div>

            <div class="adm-field">
                <label for="judul">Judul</label>
                <input type="text" id="judul" name="judul" value="{{ old('judul', $artikel->judul) }}" required>
            </div>

            <div class="adm-field" style="margin-top:14px">
                <label for="isi_artikel">Isi artikel</label>
                <textarea id="isi_artikel" name="isi_artikel" style="min-height:280px" required>{{ old('isi_artikel', $artikel->isi_artikel) }}</textarea>
            </div>

            <div class="adm-form-actions">
                <button class="adm-btn adm-btn-lime" type="submit">
                    <i class="fa-solid fa-floppy-disk"></i> {{ $mode === 'create' ? 'Terbitkan' : 'Simpan' }}
                </button>
                <a class="adm-btn adm-btn-ghost" href="{{ route('admin.artikel.index') }}">Batal</a>
            </div>
        </div>

        <div>
            <div class="adm-card">
                <div class="adm-card-head"><h3>Gambar Utama</h3></div>

                @if ($artikel->image)
                    <div class="adm-photo" style="margin-bottom:12px">
                        <img src="{{ asset($artikel->image) }}" alt="{{ $artikel->judul }}">
                    </div>
                @endif

                <div class="adm-field">
                    <label for="image">Upload gambar</label>
                    <input type="file" id="image" name="image" accept="image/*">
                    <span class="help">JPG/PNG maks 4 MB. Rasio landscape disarankan.</span>
                </div>
            </div>

            <div class="adm-card">
                <div class="adm-card-head"><h3>Publikasi</h3></div>

                <div class="adm-field">
                    <label for="status">Status</label>
                    <select id="status" name="status" required>
                        <option value="1" @selected((int) old('status', $artikel->status) === 1)>Terbit</option>
                        <option value="0" @selected((int) old('status', $artikel->status) === 0)>Draft</option>
                    </select>
                </div>
            </div>
        </div>
    </div>
</form>

@endsection
