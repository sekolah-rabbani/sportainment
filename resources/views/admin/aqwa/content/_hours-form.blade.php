@php
  $isEdit = $item !== null;
  $selectedDays = old('days', $isEdit && is_array($item->days) ? $item->days : []);
  $selectedDays = array_map('intval', (array) $selectedDays);
  // Kolom `days` menyimpan indeks hari: 0 = Senin ... 6 = Minggu.
  $dayOptions = [0 => 'Senin', 1 => 'Selasa', 2 => 'Rabu', 3 => 'Kamis', 4 => 'Jumat', 5 => 'Sabtu', 6 => 'Minggu'];
@endphp

<div style="display:flex;flex-direction:column;gap:12px">
  <div>
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Label</label>
    <input type="text" name="label" value="{{ old('label', $item->label ?? '') }}" required placeholder="Mis. Senin – Sabtu"
           style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
  </div>

  <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
    <div>
      <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Jam buka</label>
      <input type="time" name="open_time" value="{{ old('open_time', $item->open_time ?? '07:00') }}" required
             style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
    </div>

    <div>
      <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Jam tutup</label>
      <input type="time" name="close_time" value="{{ old('close_time', $item->close_time ?? '20:00') }}" required
             style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
    </div>
  </div>

  <div>
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Hari</label>
    <div style="display:flex;flex-wrap:wrap;gap:8px">
      @foreach ($dayOptions as $value => $day)
        <label style="display:flex;align-items:center;gap:5px;font-size:12.5px">
          <input type="checkbox" name="days[]" value="{{ $value }}" @checked(in_array($value, $selectedDays, true))>
          {{ $day }}
        </label>
      @endforeach
    </div>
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
