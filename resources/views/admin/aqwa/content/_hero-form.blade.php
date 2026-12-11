@php $isEdit = $item !== null; @endphp

<div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
  <div>
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Judul internal</label>
    <input type="text" name="title" value="{{ old('title', $item->title ?? '') }}"
           style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
  </div>

  <div>
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Tipe</label>
    <select name="type" required
            style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
      <option value="photo" @selected(($item->type ?? 'photo') === 'photo')>Foto</option>
      <option value="banner" @selected(($item->type ?? '') === 'banner')>Banner</option>
    </select>
  </div>

  <div style="grid-column:1/-1">
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">
      Gambar {{ $isEdit ? '(biarkan kosong kalau tidak diganti)' : '' }}
    </label>
    <input type="file" name="image" accept="image/*"
           style="width:100%;padding:8px 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
    @if ($isEdit && $item->image)
      <img src="{{ \App\Http\Controllers\Admin\Aqwa\ContentController::imageUrl($item->image) }}" alt="" style="margin-top:8px;width:100%;max-width:260px;border-radius:8px">
    @endif
  </div>

  <div style="grid-column:1/-1">
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Alt gambar</label>
    <input type="text" name="image_alt" value="{{ old('image_alt', $item->image_alt ?? '') }}"
           style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
  </div>

  <div style="grid-column:1/-1">
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Eyebrow</label>
    <input type="text" name="eyebrow" value="{{ old('eyebrow', $item->eyebrow ?? '') }}" placeholder="Mis. AQWA GYM &amp; FITNESS CENTER"
           style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
  </div>

  <div>
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Heading baris 1</label>
    <input type="text" name="heading_line_1" value="{{ old('heading_line_1', $item->heading_line_1 ?? '') }}"
           style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
  </div>

  <div>
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Heading baris 2</label>
    <input type="text" name="heading_line_2" value="{{ old('heading_line_2', $item->heading_line_2 ?? '') }}"
           style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
  </div>

  <div style="grid-column:1/-1">
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Deskripsi</label>
    <textarea name="blurb" rows="2"
              style="width:100%;padding:10px 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px;resize:vertical">{{ old('blurb', $item->blurb ?? '') }}</textarea>
  </div>

  <div>
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Tombol utama — label</label>
    <input type="text" name="primary_label" value="{{ old('primary_label', $item->primary_label ?? '') }}"
           style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
  </div>

  <div>
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Tombol utama — URL</label>
    <input type="text" name="primary_url" value="{{ old('primary_url', $item->primary_url ?? '') }}"
           style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
  </div>

  <div>
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Tombol kedua — label</label>
    <input type="text" name="secondary_label" value="{{ old('secondary_label', $item->secondary_label ?? '') }}"
           style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
  </div>

  <div>
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Tombol kedua — URL</label>
    <input type="text" name="secondary_url" value="{{ old('secondary_url', $item->secondary_url ?? '') }}"
           style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
  </div>

  <div>
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Link (banner)</label>
    <input type="text" name="link_url" value="{{ old('link_url', $item->link_url ?? '') }}"
           style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
  </div>

  <div>
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Link aria-label</label>
    <input type="text" name="link_aria_label" value="{{ old('link_aria_label', $item->link_aria_label ?? '') }}"
           style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
  </div>

  <div>
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Urutan</label>
    <input type="number" name="sort_order" min="0" value="{{ old('sort_order', $item->sort_order ?? 0) }}"
           style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
  </div>

  <div style="grid-column:1/-1">
    <label style="display:flex;align-items:center;gap:7px;font-size:13px">
      <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $item->is_active ?? true))>
      Tampilkan di situs
    </label>
  </div>
</div>

<div style="margin-top:16px;display:flex;gap:8px">
  <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm">
    <i class="fa-solid fa-floppy-disk"></i> {{ $isEdit ? 'Simpan' : 'Tambah' }}
  </button>
  <button type="button" class="adm-btn adm-btn-ghost adm-btn-sm" data-modal-close>Batal</button>
</div>
