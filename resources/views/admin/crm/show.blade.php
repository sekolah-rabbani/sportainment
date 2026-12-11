@extends('admin.layouts.app')

@section('title', 'Detail Lead')
@section('crumb', 'CRM')
@section('heading', $lead->nama)

@section('content')

<div class="adm-page-head">
    <div>
        <h2>{{ $lead->nama }}</h2>
        <p>
            {{ $lead->instansi ?: 'Tanpa instansi' }}
            • {{ $lead->labelSumber() }}
            • dibuat {{ $lead->created_at ? $lead->created_at->format('d M Y') : '—' }}
        </p>
    </div>
    <div class="adm-page-actions">
        <a class="adm-btn adm-btn-ghost" href="{{ route('admin.crm.index') }}">
            <i class="fa-solid fa-arrow-left"></i> Kembali
        </a>
    </div>
</div>

<div class="adm-grid adm-grid-side">
    <div>
        <div class="adm-card">
            <div class="adm-card-head"><h3>Data Lead</h3></div>

            <form method="POST" action="{{ route('admin.crm.update', $lead->id) }}">
                @csrf @method('PUT')
                @include('admin.crm._form', ['leadItem' => $lead])
                <div class="adm-form-actions">
                    <button class="adm-btn adm-btn-lime" type="submit"><i class="fa-solid fa-floppy-disk"></i> Simpan</button>
                </div>
            </form>
        </div>

        <div class="adm-card">
            <div class="adm-card-head"><h3>Riwayat Aktivitas</h3></div>

            @if ($lead->aktivitas->count())
                <div class="adm-timeline">
                    @foreach ($lead->aktivitas as $akt)
                        <div class="adm-timeline-item">
                            <strong>{{ $akt->ringkasan }}</strong>
                            <small>
                                {{ $akt->labelTipe() }}
                                • {{ $akt->created_at ? $akt->created_at->format('d M Y H:i') : '—' }}
                                @if ($akt->created_by) • {{ $akt->created_by }} @endif
                            </small>
                            @if ($akt->hasil)
                                <p>{{ $akt->hasil }}</p>
                            @endif
                        </div>
                    @endforeach
                </div>
            @else
                <div class="adm-empty">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                    <h4>Belum ada aktivitas</h4>
                    <p>Catat follow-up pertama di panel kanan.</p>
                </div>
            @endif
        </div>
    </div>

    <div>
        <div class="adm-card">
            <div class="adm-card-head"><h3>Catat Follow-up</h3></div>

            <form method="POST" action="{{ route('admin.crm.aktivitas', $lead->id) }}">
                @csrf

                <div class="adm-field">
                    <label for="tipe">Tipe</label>
                    <select id="tipe" name="tipe" required>
                        @foreach (\App\Models\CrmAktivitas::TIPE as $val => $label)
                            <option value="{{ $val }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="adm-field" style="margin-top:12px">
                    <label for="ringkasan">Ringkasan</label>
                    <input type="text" id="ringkasan" name="ringkasan" placeholder="Contoh: minta penawaran ekskul" required>
                </div>

                <div class="adm-field" style="margin-top:12px">
                    <label for="hasil">Hasil / catatan</label>
                    <textarea id="hasil" name="hasil" placeholder="Detail percakapan, harga yang disepakati, dsb."></textarea>
                </div>

                <div class="adm-field" style="margin-top:12px">
                    <label for="next_follow_up">Follow-up berikutnya</label>
                    <input type="date" id="next_follow_up" name="next_follow_up">
                </div>

                <div class="adm-form-actions">
                    <button class="adm-btn" type="submit"><i class="fa-solid fa-plus"></i> Simpan Aktivitas</button>
                </div>
            </form>
        </div>

        <div class="adm-card">
            <div class="adm-card-head"><h3>Ringkasan</h3></div>

            <div style="display:flex;flex-direction:column;gap:10px">
                <div style="display:flex;justify-content:space-between;align-items:center">
                    <span style="font-size:11px;color:var(--muted)">Status</span>
                    <span class="adm-badge adm-badge-info">{{ $lead->labelStatus() }}</span>
                </div>
                <div style="display:flex;justify-content:space-between;align-items:center">
                    <span style="font-size:11px;color:var(--muted)">Nilai potensi</span>
                    <b style="font-size:12px">Rp {{ number_format((int) $lead->nilai_potensi, 0, ',', '.') }}</b>
                </div>
                <div style="display:flex;justify-content:space-between;align-items:center">
                    <span style="font-size:11px;color:var(--muted)">Follow-up</span>
                    @if ($lead->next_follow_up)
                        <span class="adm-badge {{ $lead->isOverdue() ? 'adm-badge-danger' : 'adm-badge-warn' }}">
                            {{ $lead->next_follow_up->format('d M Y') }}
                        </span>
                    @else
                        <span class="adm-badge adm-badge-muted">Belum dijadwalkan</span>
                    @endif
                </div>
            </div>

            @if ($lead->no_hp)
                <a class="adm-btn adm-btn-lime" style="width:100%;margin-top:16px"
                   href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $lead->no_hp) }}" target="_blank" rel="noopener">
                    <i class="fa-brands fa-whatsapp"></i> Chat WhatsApp
                </a>
            @endif
        </div>

        <div class="adm-card">
            <div class="adm-card-head"><h3>Zona Berbahaya</h3></div>
            <form method="POST" action="{{ route('admin.crm.destroy', $lead->id) }}"
                  data-confirm="Hapus lead {{ $lead->nama }}?">
                @csrf @method('DELETE')
                <button class="adm-btn adm-btn-danger" style="width:100%" type="submit">
                    <i class="fa-solid fa-trash"></i> Hapus Lead
                </button>
            </form>
        </div>
    </div>
</div>

@endsection
