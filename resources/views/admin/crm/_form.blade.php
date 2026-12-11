@php $key = $leadItem->id ?? 'new'; @endphp

<div class="adm-form-grid">
    <div class="adm-field">
        <label for="nama_{{ $key }}">Nama</label>
        <input type="text" id="nama_{{ $key }}" name="nama" value="{{ $leadItem->nama ?? '' }}" required>
    </div>
    <div class="adm-field">
        <label for="no_hp_{{ $key }}">No HP / WhatsApp</label>
        <input type="text" id="no_hp_{{ $key }}" name="no_hp" value="{{ $leadItem->no_hp ?? '' }}" placeholder="08xxxxxxxxxx">
    </div>
    <div class="adm-field">
        <label for="email_{{ $key }}">Email</label>
        <input type="email" id="email_{{ $key }}" name="email" value="{{ $leadItem->email ?? '' }}">
    </div>
    <div class="adm-field">
        <label for="instansi_{{ $key }}">Instansi / komunitas</label>
        <input type="text" id="instansi_{{ $key }}" name="instansi" value="{{ $leadItem->instansi ?? '' }}">
    </div>
    <div class="adm-field">
        <label for="sumber_{{ $key }}">Sumber</label>
        <select id="sumber_{{ $key }}" name="sumber" required>
            @foreach (\App\Models\CrmLead::SUMBER as $val => $label)
                <option value="{{ $val }}" @selected(($leadItem->sumber ?? 'whatsapp') === $val)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="adm-field">
        <label for="status_{{ $key }}">Status</label>
        <select id="status_{{ $key }}" name="status" required>
            @foreach (\App\Models\CrmLead::STATUS as $val => $label)
                <option value="{{ $val }}" @selected(($leadItem->status ?? 'baru') === $val)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="adm-field">
        <label for="minat_{{ $key }}">Minat</label>
        <input type="text" id="minat_{{ $key }}" name="minat" value="{{ $leadItem->minat ?? '' }}" placeholder="Futsal, badminton, event sekolah">
    </div>
    <div class="adm-field">
        <label for="nilai_potensi_{{ $key }}">Nilai potensi (Rp)</label>
        <input type="number" id="nilai_potensi_{{ $key }}" name="nilai_potensi" min="0"
               value="{{ (int) ($leadItem->nilai_potensi ?? 0) }}">
    </div>
    <div class="adm-field span-2">
        <label for="next_follow_up_{{ $key }}">Jadwal follow-up berikutnya</label>
        <input type="date" id="next_follow_up_{{ $key }}" name="next_follow_up"
               value="{{ $leadItem && $leadItem->next_follow_up ? $leadItem->next_follow_up->toDateString() : '' }}">
    </div>
    <div class="adm-field span-2">
        <label for="catatan_{{ $key }}">Catatan</label>
        <textarea id="catatan_{{ $key }}" name="catatan" placeholder="Kebutuhan, budget, kendala, dsb.">{{ $leadItem->catatan ?? '' }}</textarea>
    </div>
</div>
