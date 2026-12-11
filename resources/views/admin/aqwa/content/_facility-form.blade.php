@php $isEdit = $item !== null; @endphp

<div style="display:flex;flex-direction:column;gap:12px">
  <div>
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Nama fasilitas</label>
    <input type="text" name="label" value="{{ old('label', $item->label ?? '') }}" required
           style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
  </div>

  <div>
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Keterangan</label>
    <input type="text" name="caption" value="{{ old('caption', $item->caption ?? '') }}"
           style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
  </div>

  <div>
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">
      Gambar {{ $isEdit ? '(biarkan kosong kalau tidak diganti)' : '' }}
    </label>
    <input type="file" name="image" accept="image/*"
           style="width:100%;padding:8px 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
    @if ($isEdit && $item->image)
      <img src="{{ \App\Http\Controllers\Admin\Aqwa\ContentController::imageUrl($item->image) }}" alt="" style="margin-top:8px;width:100%;max-width:220px;border-radius:8px">
    @endif
  </div>

  <div>
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Alt gambar</label>
    <input type="text" name="image_alt" value="{{ old('image_alt', $item->image_alt ?? '') }}"
           style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
  </div>

  <div>
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Urutan</label>
    <input type="number" name="sort_order" min="0" value="{{ old('sort_order', $item->sort_order ?? 0) }}"
           style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
  </div>

  <label style="display:flex;align-items:center;gap:7px;font-size:13px">
    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $item->is_active ?? true))>
    Tampilkan di situs
  </label>
</div>

<div style="margin-top:16px;display:flex;gap:8px">
  <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm">
    <i class="fa-solid fa-floppy-disk"></i> {{ $isEdit ? 'Simpan' : 'Tambah' }}
  </button>
  <button type="button" class="adm-btn adm-btn-ghost adm-btn-sm" data-modal-close>Batal</button>
</div>
