@php $key = $sesiItem->id ?? 'new'; @endphp

<div class="adm-form-grid">
    <div class="adm-field">
        <label for="sesi_{{ $key }}">Nomor sesi</label>
        <input type="text" id="sesi_{{ $key }}" name="sesi" value="{{ $sesiItem->sesi ?? '' }}" required>
    </div>
    <div class="adm-field">
        <label for="kel_sesi_{{ $key }}">Kelompok harga</label>
        <select id="kel_sesi_{{ $key }}" name="kel_sesi" required>
            <option value="1" @selected((int) ($sesiItem->kel_sesi ?? 1) === 1)>Kelompok 1 (sesi 1–9)</option>
            <option value="2" @selected((int) ($sesiItem->kel_sesi ?? 1) === 2)>Kelompok 2 (sesi 10–17)</option>
        </select>
    </div>
    <div class="adm-field">
        <label for="jam_mulai_{{ $key }}">Jam mulai</label>
        <input type="time" id="jam_mulai_{{ $key }}" name="jam_mulai"
               value="{{ $sesiItem && $sesiItem->jam_mulai ? substr((string) $sesiItem->jam_mulai, 0, 5) : '' }}" required>
    </div>
    <div class="adm-field">
        <label for="jam_selesai_{{ $key }}">Jam selesai</label>
        <input type="time" id="jam_selesai_{{ $key }}" name="jam_selesai"
               value="{{ $sesiItem && $sesiItem->jam_selesai ? substr((string) $sesiItem->jam_selesai, 0, 5) : '' }}" required>
    </div>
    <div class="adm-field span-2">
        <label for="status_{{ $key }}">Status</label>
        <select id="status_{{ $key }}" name="status" required>
            <option value="1" @selected((int) ($sesiItem->status ?? 1) === 1)>Aktif</option>
            <option value="0" @selected((int) ($sesiItem->status ?? 1) === 0)>Nonaktif</option>
        </select>
    </div>
</div>
