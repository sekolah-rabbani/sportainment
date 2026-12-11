@php $key = $voucher->id ?? 'new'; @endphp

<div class="adm-form-grid">
    <div class="adm-field">
        <label for="nama_diskon_{{ $key }}">Nama voucher</label>
        <input type="text" id="nama_diskon_{{ $key }}" name="nama_diskon" value="{{ $voucher->nama_diskon ?? '' }}" required>
    </div>
    <div class="adm-field">
        <label for="kode_diskon_{{ $key }}">Kode</label>
        <input type="text" id="kode_diskon_{{ $key }}" name="kode_diskon" value="{{ $voucher->kode_diskon ?? '' }}"
               maxlength="15" style="text-transform:uppercase" required>
    </div>
    <div class="adm-field">
        <label for="persentase_{{ $key }}">Persentase (%)</label>
        <input type="number" id="persentase_{{ $key }}" name="persentase" min="1" max="100"
               value="{{ (int) ($voucher->persentase ?? 10) }}" required>
    </div>
    <div class="adm-field">
        <label for="maks_potongan_{{ $key }}">Maks potongan (Rp)</label>
        <input type="number" id="maks_potongan_{{ $key }}" name="maks_potongan" min="0"
               value="{{ (int) ($voucher->maks_potongan ?? 10000) }}" required>
    </div>
    <div class="adm-field">
        <label for="limit_{{ $key }}">Limit pemakaian</label>
        <input type="number" id="limit_{{ $key }}" name="limit" min="1"
               value="{{ (int) ($voucher->limit ?? 10) }}" required>
    </div>
    <div class="adm-field">
        <label for="status_{{ $key }}">Status</label>
        <select id="status_{{ $key }}" name="status" required>
            <option value="1" @selected((int) ($voucher->status ?? 1) === 1)>Aktif</option>
            <option value="0" @selected((int) ($voucher->status ?? 1) === 0)>Nonaktif</option>
        </select>
    </div>
</div>
