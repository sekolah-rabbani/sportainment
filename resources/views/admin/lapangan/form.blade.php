@extends('admin.layouts.app')

@section('title', $mode === 'create' ? 'Tambah Lapangan' : 'Edit Lapangan')
@section('crumb', 'Lapangan')
@section('heading', $mode === 'create' ? 'Tambah Lapangan' : 'Edit Lapangan')

@section('content')

<div class="adm-page-head">
    <div>
        <h2>{{ $mode === 'create' ? 'Lapangan' : $lapangan->nama }}</h2>
        <p>Harga dibagi dua kelompok sesi: sesi 1–9 dan sesi 10–17, masing-masing untuk weekday dan weekend.</p>
    </div>
    <div class="adm-page-actions">
        <a class="adm-btn adm-btn-ghost" href="{{ route('admin.lapangan.index') }}">
            <i class="fa-solid fa-arrow-left"></i> Kembali
        </a>
    </div>
</div>

<form method="POST"
      action="{{ $mode === 'create' ? route('admin.lapangan.store') : route('admin.lapangan.update', $lapangan->id) }}"
      enctype="multipart/form-data">
    @csrf
    @if ($mode === 'edit') @method('PUT') @endif

    <div class="adm-grid adm-grid-side">
        <div>
            <div class="adm-card">
                <div class="adm-card-head"><h3>Informasi Dasar</h3></div>

                <div class="adm-form-grid">
                    <div class="adm-field">
                        <label for="nama">Nama lapangan</label>
                        <input type="text" id="nama" name="nama" value="{{ old('nama', $lapangan->nama) }}" required>
                    </div>
                    <div class="adm-field">
                        <label for="id_jenis_lapang">Jenis</label>
                        <select id="id_jenis_lapang" name="id_jenis_lapang" required>
                            @foreach ($jenis->unique('id_lapang') as $j)
                                <option value="{{ $j->id_lapang }}" @selected((int) old('id_jenis_lapang', $lapangan->id_jenis_lapang) === (int) $j->id_lapang)>
                                    {{ $j->jenis_lapang }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="adm-field">
                        <label for="status">Status operasional</label>
                        <select id="status" name="status" required>
                            <option value="1" @selected((int) old('status', $lapangan->status) === 1)>Aktif</option>
                            <option value="0" @selected((int) old('status', $lapangan->status) === 0)>Nonaktif</option>
                        </select>
                    </div>
                    <div class="adm-field">
                        <label for="urutan">Urutan tampil</label>
                        <input type="number" id="urutan" name="urutan" min="0" value="{{ old('urutan', $lapangan->urutan ?? 0) }}">
                    </div>
                    <div class="adm-field span-2">
                        <label for="catatan">Catatan operasional</label>
                        <textarea id="catatan" name="catatan" placeholder="Contoh: lantai vinyl, ring basket bisa diturunkan.">{{ old('catatan', $lapangan->catatan) }}</textarea>
                    </div>
                </div>
            </div>

            <div class="adm-card">
                <div class="adm-card-head">
                    <h3>Harga Sewa</h3>
                    <small>Rupiah per jam</small>
                </div>

                <div class="adm-form-grid">
                    <div class="adm-field">
                        <label for="harga_weekday_perjam_1">Weekday — sesi 1–9</label>
                        <input type="number" id="harga_weekday_perjam_1" name="harga_weekday_perjam_1" min="0"
                               value="{{ old('harga_weekday_perjam_1', (int) $lapangan->harga_weekday_perjam_1) }}" required>
                    </div>
                    <div class="adm-field">
                        <label for="harga_weekday_perjam_2">Weekday — sesi 10–17</label>
                        <input type="number" id="harga_weekday_perjam_2" name="harga_weekday_perjam_2" min="0"
                               value="{{ old('harga_weekday_perjam_2', (int) $lapangan->harga_weekday_perjam_2) }}" required>
                    </div>
                    <div class="adm-field">
                        <label for="harga_weekend_perjam_1">Weekend — sesi 1–9</label>
                        <input type="number" id="harga_weekend_perjam_1" name="harga_weekend_perjam_1" min="0"
                               value="{{ old('harga_weekend_perjam_1', (int) $lapangan->harga_weekend_perjam_1) }}" required>
                    </div>
                    <div class="adm-field">
                        <label for="harga_weekend_perjam_2">Weekend — sesi 10–17</label>
                        <input type="number" id="harga_weekend_perjam_2" name="harga_weekend_perjam_2" min="0"
                               value="{{ old('harga_weekend_perjam_2', (int) $lapangan->harga_weekend_perjam_2) }}" required>
                    </div>
                </div>
            </div>
        </div>

        <div>
            <div class="adm-card">
                <div class="adm-card-head">
                    <h3>Foto Lapangan</h3>
                    <small>JPG/PNG maks 4 MB</small>
                </div>

                <div class="adm-photo-grid" style="margin-bottom:14px">
                    @foreach (['img_1' => 'Utama', 'img_2' => 'Detail', 'img_3' => 'Suasana'] as $kolom => $label)
                        <div class="adm-photo">
                            @if ($lapangan->{$kolom})
                                <img src="{{ asset($lapangan->{$kolom}) }}" alt="{{ $label }}">
                                <span class="tag">{{ $label }}</span>
                            @else
                                <div class="empty">{{ $label }}<br>belum ada</div>
                            @endif
                        </div>
                    @endforeach
                </div>

                <div class="adm-field">
                    <label for="foto_1">Foto utama</label>
                    <input type="file" id="foto_1" name="foto_1" accept="image/*">
                </div>
                <div class="adm-field" style="margin-top:12px">
                    <label for="foto_2">Foto detail</label>
                    <input type="file" id="foto_2" name="foto_2" accept="image/*">
                </div>
                <div class="adm-field" style="margin-top:12px">
                    <label for="foto_3">Foto suasana</label>
                    <input type="file" id="foto_3" name="foto_3" accept="image/*">
                </div>

                @if ($mode === 'edit')
                    <div style="margin-top:14px;display:flex;flex-direction:column;gap:6px">
                        @foreach (['img_1' => 'Utama', 'img_2' => 'Detail', 'img_3' => 'Suasana'] as $kolom => $label)
                            @if ($lapangan->{$kolom})
                                <form method="POST" action="{{ route('admin.lapangan.foto.destroy', [$lapangan->id, $kolom]) }}"
                                      data-confirm="Hapus foto {{ $label }}?">
                                    @csrf @method('DELETE')
                                    <button class="adm-btn adm-btn-ghost adm-btn-sm" style="width:100%" type="submit">
                                        <i class="fa-solid fa-trash"></i> Hapus foto {{ $label }}
                                    </button>
                                </form>
                            @endif
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="adm-card">
                <div class="adm-form-actions" style="margin:0;padding:0;border:0">
                    <button class="adm-btn adm-btn-lime" type="submit">
                        <i class="fa-solid fa-floppy-disk"></i> {{ $mode === 'create' ? 'Simpan Lapangan' : 'Simpan Perubahan' }}
                    </button>
                    <a class="adm-btn adm-btn-ghost" href="{{ route('admin.lapangan.index') }}">Batal</a>
                </div>
            </div>
        </div>
    </div>
</form>

@endsection
