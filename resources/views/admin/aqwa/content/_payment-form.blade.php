@php $isEdit = $item !== null; @endphp

<div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
  <div>
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Kode</label>
    <input type="text" name="code" value="{{ old('code', $item->code ?? '') }}" required placeholder="Mis. bca_va"
           style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
  </div>

  <div>
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Nama</label>
    <input type="text" name="name" value="{{ old('name', $item->name ?? '') }}" required
           style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
  </div>

  <div>
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Tipe</label>
    <select name="type" required
            style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
      @foreach (['bank_transfer' => 'Transfer Bank', 'qris' => 'QRIS', 'cash' => 'Bayar di Tempat', 'ewallet' => 'E-Wallet'] as $val => $label)
        <option value="{{ $val }}" @selected(($item->type ?? 'bank_transfer') === $val)>{{ $label }}</option>
      @endforeach
    </select>
  </div>

  <div>
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Grup</label>
    <input type="text" name="group_key" value="{{ old('group_key', $item->group_key ?? '') }}" placeholder="Mis. transfer"
           style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
  </div>

  <div style="grid-column:1/-1">
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Deskripsi</label>
    <input type="text" name="description" value="{{ old('description', $item->description ?? '') }}"
           style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
  </div>

  <div>
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Nama bank</label>
    <input type="text" name="bank_name" value="{{ old('bank_name', $item->bank_name ?? '') }}"
           style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
  </div>

  <div>
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Nomor rekening</label>
    <input type="text" name="account_number" value="{{ old('account_number', $item->account_number ?? '') }}"
           style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
  </div>

  <div>
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Atas nama</label>
    <input type="text" name="account_holder" value="{{ old('account_holder', $item->account_holder ?? '') }}"
           style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
  </div>

  <div>
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Nama merchant (QRIS)</label>
    <input type="text" name="merchant_name" value="{{ old('merchant_name', $item->merchant_name ?? '') }}"
           style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
  </div>

  <div style="grid-column:1/-1">
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Instruksi</label>
    <textarea name="instructions" rows="3"
              style="width:100%;padding:10px 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px;resize:vertical">{{ old('instructions', $item->instructions ?? '') }}</textarea>
  </div>

  <div style="grid-column:1/-1">
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">
      Logo {{ $isEdit ? '(biarkan kosong kalau tidak diganti)' : '' }}
    </label>
    <input type="file" name="logo" accept="image/*"
           style="width:100%;padding:8px 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
    @if ($isEdit && $item->logo)
      <img src="{{ \App\Http\Controllers\Admin\Aqwa\ContentController::imageUrl($item->logo) }}" alt="" style="margin-top:8px;height:40px;object-fit:contain">
    @endif
  </div>

  <div>
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Urutan</label>
    <input type="number" name="sort_order" min="0" value="{{ old('sort_order', $item->sort_order ?? 0) }}"
           style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
  </div>

  <div style="grid-column:1/-1;display:flex;gap:16px;flex-wrap:wrap">
    <label style="display:flex;align-items:center;gap:7px;font-size:13px">
      <input type="checkbox" name="is_visible" value="1" @checked(old('is_visible', $item->is_visible ?? true))>
      Tampilkan di checkout
    </label>
    <label style="display:flex;align-items:center;gap:7px;font-size:13px">
      <input type="checkbox" name="is_available" value="1" @checked(old('is_available', $item->is_available ?? true))>
      Tersedia
    </label>
  </div>
</div>

<div style="margin-top:16px;display:flex;gap:8px">
  <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm">
    <i class="fa-solid fa-floppy-disk"></i> {{ $isEdit ? 'Simpan' : 'Tambah' }}
  </button>
  <button type="button" class="adm-btn adm-btn-ghost adm-btn-sm" data-modal-close>Batal</button>
</div>
