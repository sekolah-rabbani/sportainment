@php
  $isEdit = $plan !== null;
  $featuresText = $isEdit && is_array($plan->features) ? implode("\n", $plan->features) : '';
@endphp

<div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
  <div>
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Nama paket</label>
    <input type="text" name="name" value="{{ old('name', $plan->name ?? '') }}" required
           style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
  </div>

  <div>
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Kode</label>
    <input type="text" name="code" value="{{ old('code', $plan->code ?? '') }}" placeholder="otomatis dari nama"
           style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
  </div>

  <div>
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Tipe</label>
    <select name="type" required id="planType{{ $isEdit ? $plan->id : 'New' }}"
            style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
      <option value="membership" @selected(($plan->type ?? 'membership') === 'membership')>Membership Gym</option>
      <option value="visit" @selected(($plan->type ?? '') === 'visit')>Per Visit</option>
      <option value="pt" @selected(($plan->type ?? '') === 'pt')>Personal Trainer (PT)</option>
    </select>
    <p style="font-size:11px;color:var(--muted);margin-top:4px">
      Membership = akses gym. PT = pendampingan trainer (dijual terpisah).
    </p>
  </div>

  <div>
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Durasi (bulan)</label>
    <input type="number" name="duration_months" min="0" max="60" value="{{ old('duration_months', $plan->duration_months ?? 1) }}" required
           style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
    <p style="font-size:11px;color:var(--muted);margin-top:4px">1 bulan = 30 hari. Isi 0 untuk paket visit &amp; PT.</p>
  </div>

  {{-- Field khusus paket PT --}}
  <div style="grid-column:1/-1;display:none" id="planPtFields{{ $isEdit ? $plan->id : 'New' }}">
    <div style="display:grid;grid-template-columns:1fr 1fr 1fr;gap:12px;padding:12px;border-radius:10px;background:#f4f0fd;border:1px solid rgba(91,63,168,.2)">
      <div>
        <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:#5b3fa8;margin-bottom:6px">Jumlah sesi</label>
        <input type="number" name="session_count" min="1" max="200"
               value="{{ old('session_count', $plan->session_count ?? '') }}" placeholder="6"
               style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
      </div>
      <div>
        <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:#5b3fa8;margin-bottom:6px">Masa berlaku (bulan)</label>
        <input type="number" name="validity_months" min="1" max="60"
               value="{{ old('validity_months', $plan->validity_months ?? '') }}" placeholder="3"
               style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
      </div>
      <div>
        <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:#5b3fa8;margin-bottom:6px">Durasi 1 sesi (menit)</label>
        <input type="number" name="session_duration_minutes" min="15" max="240"
               value="{{ old('session_duration_minutes', $plan->session_duration_minutes ?? 60) }}"
               style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
      </div>
    </div>
  </div>

  <div>
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Satuan harga</label>
    <input type="text" name="price_unit" value="{{ old('price_unit', $plan->price_unit ?? 'bulan') }}" required
           style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
  </div>

  <div>
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Urutan</label>
    <input type="number" name="sort_order" min="0" value="{{ old('sort_order', $plan->sort_order ?? 0) }}"
           style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
  </div>

  <div>
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Harga normal</label>
    <input type="number" name="price" min="0" value="{{ old('price', $plan->price ?? 0) }}" required
           style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
    <p style="font-size:11px;color:var(--muted);margin-top:5px">Harga yang dipakai saat tidak ada promo.</p>
  </div>

  <div>
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Harga promo</label>
    <input type="number" name="promo_price" min="0" value="{{ old('promo_price', $plan->promo_price ?? '') }}"
           style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
    <p style="font-size:11px;color:var(--muted);margin-top:5px">Kosongkan kalau tidak ada promo.</p>
  </div>

  <div>
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Promo mulai</label>
    <input type="date" name="promo_starts_at" value="{{ old('promo_starts_at', $plan?->promo_starts_at?->toDateString()) }}"
           style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
    <p style="font-size:11px;color:var(--muted);margin-top:5px">Kosong = promo langsung berlaku.</p>
  </div>

  <div>
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Promo berakhir</label>
    <input type="date" name="promo_ends_at" value="{{ old('promo_ends_at', $plan?->promo_ends_at?->toDateString()) }}"
           style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
    <p style="font-size:11px;color:var(--muted);margin-top:5px">Kosong = promo tanpa batas waktu.</p>
  </div>

  <div style="grid-column:1/-1">
    <div style="background:#f7f7fa;border:1px solid var(--line);border-radius:10px;padding:12px;font-size:12px;color:var(--muted)">
      <strong style="color:var(--ink)">Cara kerja:</strong>
      harga promo otomatis dipakai saat tanggal hari ini berada di antara
      <em>promo mulai</em> dan <em>promo berakhir</em>. Di luar rentang itu,
      harga normal yang dipakai. Harga coret di halaman publik diambil dari
      harga normal.
    </div>
  </div>

  <div style="grid-column:1/-1">
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Deskripsi</label>
    <textarea name="description" rows="2"
              style="width:100%;padding:10px 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px;resize:vertical">{{ old('description', $plan->description ?? '') }}</textarea>
  </div>

  <div style="grid-column:1/-1">
    <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Fitur (satu per baris)</label>
    <textarea name="features" rows="4" placeholder="Akses gym penuh&#10;Konsultasi coach&#10;Loker gratis"
              style="width:100%;padding:10px 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px;resize:vertical">{{ old('features', $featuresText) }}</textarea>
  </div>

  <div style="grid-column:1/-1;display:flex;gap:16px;flex-wrap:wrap">
    <label style="display:flex;align-items:center;gap:7px;font-size:13px">
      <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $plan->is_active ?? true))>
      Aktif
    </label>
    <label style="display:flex;align-items:center;gap:7px;font-size:13px">
      <input type="checkbox" name="is_purchasable" value="1" @checked(old('is_purchasable', $plan->is_purchasable ?? true))>
      Bisa dibeli
    </label>
    <label style="display:flex;align-items:center;gap:7px;font-size:13px">
      <input type="checkbox" name="is_popular" value="1" @checked(old('is_popular', $plan->is_popular ?? false))>
      Tandai populer
    </label>
  </div>
</div>

<div style="margin-top:16px;display:flex;gap:8px">
  <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm">
    <i class="fa-solid fa-floppy-disk"></i> {{ $isEdit ? 'Simpan perubahan' : 'Tambah paket' }}
  </button>
  <button type="button" class="adm-btn adm-btn-ghost adm-btn-sm" data-modal-close>Batal</button>
</div>

<script>
(function () {
  var key = '{{ $isEdit ? $plan->id : 'New' }}';
  var type = document.getElementById('planType' + key);
  var ptFields = document.getElementById('planPtFields' + key);

  if (!type || !ptFields) return;

  function sync() {
    ptFields.style.display = type.value === 'pt' ? '' : 'none';
  }

  type.addEventListener('change', sync);
  sync();
})();
</script>
