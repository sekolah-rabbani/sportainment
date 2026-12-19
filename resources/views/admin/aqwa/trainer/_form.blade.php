@php
  $isEdit = $item !== null;
  $labelStyle = 'display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px';
  $inputStyle = 'width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px';
@endphp

<div style="display:flex;flex-direction:column;gap:12px">
  <div>
    <label style="{{ $labelStyle }}">Nama lengkap</label>
    <input type="text" name="name" value="{{ old('name', $item->name ?? '') }}" required
           placeholder="Mis. Coach Rizky" style="{{ $inputStyle }}">
  </div>

  <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
    <div>
      <label style="{{ $labelStyle }}">Gender</label>
      <select name="gender" required style="{{ $inputStyle }}">
        <option value="ikhwan" @selected(old('gender', $item->gender ?? '') === 'ikhwan')>Laki-laki</option>
        <option value="akhwat" @selected(old('gender', $item->gender ?? '') === 'akhwat')>Perempuan</option>
      </select>
    </div>
    <div>
      <label style="{{ $labelStyle }}">Nomor WhatsApp</label>
      <input type="text" name="phone" value="{{ old('phone', $item->phone ?? '') }}" required
             placeholder="08xxxxxxxxxx" style="{{ $inputStyle }}">
    </div>
  </div>

  <div>
    <label style="{{ $labelStyle }}">Email (opsional)</label>
    <input type="email" name="email" value="{{ old('email', $item->email ?? '') }}"
           placeholder="pt@aqwa.id" style="{{ $inputStyle }}">
  </div>

  <div>
    <label style="{{ $labelStyle }}">Spesialisasi (opsional)</label>
    <input type="text" name="specialization" value="{{ old('specialization', $item->specialization ?? '') }}"
           placeholder="Mis. Strength & Conditioning" style="{{ $inputStyle }}">
  </div>

  <div>
    <label style="{{ $labelStyle }}">Bio singkat (opsional)</label>
    <textarea name="bio" rows="3" placeholder="Pengalaman, sertifikasi, pendekatan latihan..."
              style="width:100%;padding:10px 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px;resize:vertical">{{ old('bio', $item->bio ?? '') }}</textarea>
  </div>

  <div>
    <label style="{{ $labelStyle }}">Foto (opsional)</label>
    @if ($isEdit && $item->photo_src)
      <div style="display:flex;align-items:center;gap:10px;margin-bottom:8px">
        <img src="{{ $item->photo_src }}" alt="{{ $item->name }}"
             style="width:52px;height:52px;border-radius:50%;object-fit:cover">
        <span style="font-size:11.5px;color:var(--muted)">Foto saat ini</span>
      </div>
    @endif
    <input type="file" name="photo" accept="image/*"
           style="width:100%;padding:8px 10px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:12.5px">
  </div>

  <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
    <div>
      <label style="{{ $labelStyle }}">Urutan tampil</label>
      <input type="number" name="sort_order" min="0" value="{{ old('sort_order', $item->sort_order ?? 0) }}"
             style="{{ $inputStyle }}">
    </div>
    <div style="display:flex;align-items:flex-end">
      <label style="display:flex;align-items:center;gap:7px;font-size:13px">
        <input type="hidden" name="is_active" value="0">
        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $isEdit ? $item->is_active : true))>
        Aktif
      </label>
    </div>
  </div>
</div>

<div style="margin-top:16px;display:flex;gap:8px">
  <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm">
    <i class="fa-solid fa-floppy-disk"></i> {{ $isEdit ? 'Simpan' : 'Tambah' }}
  </button>
  <button type="button" class="adm-btn adm-btn-ghost adm-btn-sm" data-modal-close>Batal</button>
</div>
