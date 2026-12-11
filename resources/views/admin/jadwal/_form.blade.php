@php
    $targetValue = 'all';
    if ($blok && $blok->id_lapangan) {
        $targetValue = 'lap:'.$blok->id_lapangan;
    } elseif ($blok && $blok->id_jenis_lapang) {
        $targetValue = 'jenis:'.$blok->id_jenis_lapang;
    }
@endphp

<div class="adm-form-grid">
    <div class="adm-field">
        <label for="tipe_{{ $blok->id ?? 'new' }}">Tipe blokir</label>
        <select id="tipe_{{ $blok->id ?? 'new' }}" name="tipe" required>
            @foreach (\App\Models\LapanganBlok::TIPE as $key => $label)
                <option value="{{ $key }}" @selected(($blok->tipe ?? 'maintenance') === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </div>

    <div class="adm-field">
        <label for="target_{{ $blok->id ?? 'new' }}">Berlaku untuk</label>
        <select id="target_{{ $blok->id ?? 'new' }}" name="target" required>
            <option value="all" @selected($targetValue === 'all')>Semua lapangan</option>
            <optgroup label="Per jenis">
                @foreach ($jenis->unique('id_lapang') as $j)
                    <option value="jenis:{{ $j->id_lapang }}" @selected($targetValue === 'jenis:'.$j->id_lapang)>
                        Semua {{ $j->jenis_lapang }}
                    </option>
                @endforeach
            </optgroup>
            <optgroup label="Per lapangan">
                @foreach ($lapangan as $lap)
                    <option value="lap:{{ $lap->id }}" @selected($targetValue === 'lap:'.$lap->id)>
                        {{ $lap->nama }}
                    </option>
                @endforeach
            </optgroup>
        </select>
    </div>

    <div class="adm-field span-2">
        <label for="judul_{{ $blok->id ?? 'new' }}">Judul</label>
        <input type="text" id="judul_{{ $blok->id ?? 'new' }}" name="judul"
               value="{{ $blok->judul ?? '' }}" placeholder="Contoh: Ekskul Futsal SMP QLP" required>
    </div>

    <div class="adm-field">
        <label for="tgl_mulai_{{ $blok->id ?? 'new' }}">Tanggal mulai</label>
        <input type="date" id="tgl_mulai_{{ $blok->id ?? 'new' }}" name="tgl_mulai"
               value="{{ $blok && $blok->tgl_mulai ? $blok->tgl_mulai->toDateString() : now('Asia/Jakarta')->toDateString() }}" required>
    </div>

    <div class="adm-field">
        <label for="tgl_selesai_{{ $blok->id ?? 'new' }}">Tanggal selesai</label>
        <input type="date" id="tgl_selesai_{{ $blok->id ?? 'new' }}" name="tgl_selesai"
               value="{{ $blok && $blok->tgl_selesai ? $blok->tgl_selesai->toDateString() : now('Asia/Jakarta')->toDateString() }}" required>
    </div>

    <div class="adm-field span-2">
        <label class="adm-check" for="is_all_day_{{ $blok->id ?? 'new' }}">
            <input type="checkbox" id="is_all_day_{{ $blok->id ?? 'new' }}" name="is_all_day" value="1"
                   @checked(! $blok || $blok->is_all_day)>
            Blokir sepanjang hari
        </label>
    </div>

    <div class="adm-field">
        <label for="jam_mulai_{{ $blok->id ?? 'new' }}">Jam mulai</label>
        <input type="time" id="jam_mulai_{{ $blok->id ?? 'new' }}" name="jam_mulai"
               value="{{ $blok && $blok->jam_mulai ? substr((string) $blok->jam_mulai, 0, 5) : '' }}">
    </div>

    <div class="adm-field">
        <label for="jam_selesai_{{ $blok->id ?? 'new' }}">Jam selesai</label>
        <input type="time" id="jam_selesai_{{ $blok->id ?? 'new' }}" name="jam_selesai"
               value="{{ $blok && $blok->jam_selesai ? substr((string) $blok->jam_selesai, 0, 5) : '' }}">
    </div>

    <div class="adm-field span-2">
        <label for="keterangan_{{ $blok->id ?? 'new' }}">Keterangan</label>
        <textarea id="keterangan_{{ $blok->id ?? 'new' }}" name="keterangan"
                  placeholder="Detail acara, penanggung jawab, atau catatan maintenance.">{{ $blok->keterangan ?? '' }}</textarea>
    </div>
</div>
