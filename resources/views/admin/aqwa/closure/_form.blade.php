@php
  $isEdit = $item !== null;
  $isAllDay = (bool) old('is_all_day', $isEdit ? $item->is_all_day : true);
  $startDate = old('start_date', $isEdit ? $item->start_date?->format('Y-m-d') : now('Asia/Jakarta')->toDateString());
  $endDate = old('end_date', $isEdit ? $item->end_date?->format('Y-m-d') : now('Asia/Jakarta')->toDateString());
  $startTime = old('start_time', $isEdit ? $item->start_time : '13:00');
  $endTime = old('end_time', $isEdit ? $item->end_time : '15:00');
  $labelStyle = 'display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px';
  $inputStyle = 'width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px';
@endphp

<div style="display:flex;flex-direction:column;gap:12px">
  <div>
    <label style="{{ $labelStyle }}">Judul</label>
    <input type="text" name="title" value="{{ old('title', $item->title ?? '') }}" required
           placeholder="Mis. Libur Tahun Baru" style="{{ $inputStyle }}">
  </div>

  <div>
    <label style="{{ $labelStyle }}">Jenis</label>
    <select name="type" required style="{{ $inputStyle }}">
      @foreach ($typeOptions as $value => $label)
        <option value="{{ $value }}" @selected(old('type', $item->type ?? 'holiday') === $value)>{{ $label }}</option>
      @endforeach
    </select>
  </div>

  <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
    <div>
      <label style="{{ $labelStyle }}">Tanggal mulai</label>
      <input type="date" name="start_date" value="{{ $startDate }}" required style="{{ $inputStyle }}">
    </div>
    <div>
      <label style="{{ $labelStyle }}">Tanggal selesai</label>
      <input type="date" name="end_date" value="{{ $endDate }}" required style="{{ $inputStyle }}">
    </div>
  </div>

  <label style="display:flex;align-items:center;gap:7px;font-size:13px">
    <input type="hidden" name="is_all_day" value="0">
    <input type="checkbox" name="is_all_day" value="1" id="closureAllDay{{ $isEdit ? $item->id : 'New' }}"
           @checked($isAllDay)>
    Tutup sepanjang hari
  </label>

  <div id="closureTimeWrap{{ $isEdit ? $item->id : 'New' }}"
       style="display:{{ $isAllDay ? 'none' : 'grid' }};grid-template-columns:1fr 1fr;gap:12px">
    <div>
      <label style="{{ $labelStyle }}">Jam mulai tutup</label>
      <input type="time" name="start_time" value="{{ $startTime }}" style="{{ $inputStyle }}">
    </div>
    <div>
      <label style="{{ $labelStyle }}">Jam selesai tutup</label>
      <input type="time" name="end_time" value="{{ $endTime }}" style="{{ $inputStyle }}">
    </div>
  </div>

  <div>
    <label style="{{ $labelStyle }}">Keterangan (opsional)</label>
    <textarea name="description" rows="3" placeholder="Mis. cleaning area angkat beban"
              style="width:100%;padding:10px 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px;resize:vertical">{{ old('description', $item->description ?? '') }}</textarea>
  </div>

  <label style="display:flex;align-items:center;gap:7px;font-size:13px">
    <input type="hidden" name="is_active" value="0">
    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $isEdit ? $item->is_active : true))>
    Aktifkan penutupan
  </label>
</div>

<div style="margin-top:16px;display:flex;gap:8px">
  <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm">
    <i class="fa-solid fa-floppy-disk"></i> {{ $isEdit ? 'Simpan' : 'Tambah' }}
  </button>
  <button type="button" class="adm-btn adm-btn-ghost adm-btn-sm" data-modal-close>Batal</button>
</div>

<script>
(function () {
  var key = '{{ $isEdit ? $item->id : 'New' }}';
  var allDay = document.getElementById('closureAllDay' + key);
  var wrap = document.getElementById('closureTimeWrap' + key);

  if (!allDay || !wrap) return;

  function sync() {
    wrap.style.display = allDay.checked ? 'none' : 'grid';
  }

  allDay.addEventListener('change', sync);
  sync();
})();
</script>
