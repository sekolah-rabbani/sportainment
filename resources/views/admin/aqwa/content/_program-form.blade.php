@php
  $isEdit = $item !== null;
  $existing = $isEdit ? $item->items : collect();
  $rows = max(3, $existing->count() + 1);
@endphp

<div style="display:flex;flex-direction:column;gap:12px">
  <div>
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Nama program</label>
    <input type="text" name="name" value="{{ old('name', $item->name ?? '') }}" required
           style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
  </div>

  <div>
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Deskripsi</label>
    <textarea name="description" rows="2"
              style="width:100%;padding:10px 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px;resize:vertical">{{ old('description', $item->description ?? '') }}</textarea>
  </div>

  <div>
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Gerakan</label>
    <div style="display:flex;flex-direction:column;gap:6px">
      @for ($i = 0; $i < $rows; $i++)
        @php
          $row = $existing->get($i);
        @endphp
        <div style="display:grid;grid-template-columns:1.6fr 1fr;gap:6px">
          <input type="text" name="activities[]" value="{{ $row?->activity }}" placeholder="Nama gerakan"
                 style="height:38px;padding:0 10px;border:1px solid var(--line-strong);border-radius:9px;background:#fff;font-size:12.5px">
          <input type="text" name="reps[]" value="{{ $row?->reps }}" placeholder="Reps / durasi"
                 style="height:38px;padding:0 10px;border:1px solid var(--line-strong);border-radius:9px;background:#fff;font-size:12.5px">
        </div>
      @endfor
    </div>
    <p style="font-size:11px;color:var(--muted);margin-top:6px">Kosongkan nama gerakan untuk menghapus baris.</p>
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
