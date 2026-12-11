@php $isEdit = $voucher !== null; @endphp

<div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
  <div>
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Kode</label>
    <input type="text" name="code" value="{{ old('code', $voucher->code ?? '') }}" required placeholder="MIS. AQWA10"
           style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px;text-transform:uppercase">
  </div>

  <div>
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Nama</label>
    <input type="text" name="name" value="{{ old('name', $voucher->name ?? '') }}" required
           style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
  </div>

  <div>
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Tipe</label>
    <select name="type" required
            style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
      <option value="percent" @selected(($voucher->type ?? 'percent') === 'percent')>Persen (%)</option>
      <option value="fixed" @selected(($voucher->type ?? '') === 'fixed')>Nominal (Rp)</option>
    </select>
  </div>

  <div>
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Nilai</label>
    <input type="number" name="value" min="1" value="{{ old('value', $voucher->value ?? '') }}" required
           style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
  </div>

  <div>
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Maks diskon</label>
    <input type="number" name="max_discount" min="0" value="{{ old('max_discount', $voucher->max_discount ?? '') }}" placeholder="kosong = tanpa batas"
           style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
  </div>

  <div>
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Min belanja</label>
    <input type="number" name="min_purchase" min="0" value="{{ old('min_purchase', $voucher->min_purchase ?? 0) }}"
           style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
  </div>

  <div>
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Kuota</label>
    <input type="number" name="quota" min="0" value="{{ old('quota', $voucher->quota ?? '') }}" placeholder="kosong = tanpa batas"
           style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
  </div>

  <div>
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Limit per member</label>
    <input type="number" name="per_user_limit" min="1" value="{{ old('per_user_limit', $voucher->per_user_limit ?? 1) }}"
           style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
  </div>

  <div>
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Mulai</label>
    <input type="date" name="starts_at" value="{{ old('starts_at', $voucher?->starts_at?->toDateString()) }}"
           style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
  </div>

  <div>
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Berakhir</label>
    <input type="date" name="ends_at" value="{{ old('ends_at', $voucher?->ends_at?->toDateString()) }}"
           style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
  </div>

  <div style="grid-column:1/-1">
    <label style="display:flex;align-items:center;gap:7px;font-size:13px">
      <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $voucher->is_active ?? true))>
      Aktif
    </label>
  </div>
</div>

<div style="margin-top:16px;display:flex;gap:8px">
  <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm">
    <i class="fa-solid fa-floppy-disk"></i> {{ $isEdit ? 'Simpan perubahan' : 'Tambah voucher' }}
  </button>
  <button type="button" class="adm-btn adm-btn-ghost adm-btn-sm" data-modal-close>Batal</button>
</div>
