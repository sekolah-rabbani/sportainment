@extends('admin.layouts.app')

@section('title', 'CRM')
@section('crumb', 'Pelanggan')
@section('heading', 'CRM')

@section('content')

<div class="adm-page-head">
    <div>
        <h2>Pipeline <em>Prospek</em></h2>
        <p>Kelola lead dari WhatsApp, Instagram, sekolah, dan walk-in. Catat follow-up agar tidak ada prospek yang terlewat.</p>
    </div>
    <div class="adm-page-actions">
        <button class="adm-btn adm-btn-lime" type="button" data-modal-open="modalLead">
            <i class="fa-solid fa-plus"></i> Lead Baru
        </button>
    </div>
</div>

<div class="adm-stats">
    <div class="adm-stat">
        <div class="label">Total Lead</div>
        <div class="value">{{ number_format($ringkasan['total']) }}</div>
        <div class="hint">{{ $ringkasan['baru'] }} belum dihubungi</div>
    </div>
    <div class="adm-stat accent-lime">
        <div class="label">Deal</div>
        <div class="value">{{ number_format($ringkasan['deal']) }}</div>
        <div class="hint">Sudah jadi pelanggan</div>
    </div>
    <div class="adm-stat">
        <div class="label">Follow-up Jatuh Tempo</div>
        <div class="value">{{ number_format($ringkasan['follow_up']) }}</div>
        <div class="hint">Perlu dihubungi hari ini</div>
    </div>
    <div class="adm-stat accent-violet">
        <div class="label">Nilai Potensi</div>
        <div class="value" style="font-size:22px">Rp {{ number_format($ringkasan['potensi'], 0, ',', '.') }}</div>
        <div class="hint">Dari lead aktif</div>
    </div>
</div>

<div class="adm-card">
    <form class="adm-filters" method="GET" action="{{ route('admin.crm.index') }}">
        <div class="adm-field">
            <label for="q">Cari</label>
            <input type="text" id="q" name="q" value="{{ $cari }}" placeholder="Nama, no HP, instansi">
        </div>
        <div class="adm-field">
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="">Semua status</option>
                @foreach (\App\Models\CrmLead::STATUS as $key => $label)
                    <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <button class="adm-btn" type="submit"><i class="fa-solid fa-filter"></i> Terapkan</button>
        <a class="adm-btn adm-btn-ghost" href="{{ route('admin.crm.index') }}">Reset</a>
    </form>

    @if ($lead->count())
        <div class="adm-kanban">
            @foreach (\App\Models\CrmLead::STATUS as $key => $label)
                <div class="adm-kanban-col">
                    <h4>{{ $label }} <span>{{ $perStatus[$key]->count() }}</span></h4>

                    @forelse ($perStatus[$key] as $item)
                        <a class="adm-lead-card" href="{{ route('admin.crm.show', $item->id) }}">
                            <b>{{ $item->nama }}</b>
                            <small>{{ $item->instansi ?: $item->labelSumber() }}</small>
                            <div class="meta">
                                @if ($item->no_hp)
                                    <span class="adm-badge adm-badge-muted">{{ $item->no_hp }}</span>
                                @endif
                                @if ($item->isOverdue())
                                    <span class="adm-badge adm-badge-danger">Follow-up lewat</span>
                                @elseif ($item->next_follow_up)
                                    <span class="adm-badge adm-badge-warn">{{ $item->next_follow_up->format('d M') }}</span>
                                @endif
                            </div>
                        </a>
                    @empty
                        <p style="font-size:10px;color:var(--muted);padding:6px 2px">Kosong</p>
                    @endforelse
                </div>
            @endforeach
        </div>
    @else
        <div class="adm-empty">
            <i class="fa-solid fa-handshake"></i>
            <h4>Belum ada lead</h4>
            <p>Tambahkan prospek pertama untuk mulai membangun pipeline.</p>
        </div>
    @endif
</div>

<div class="adm-modal" id="modalLead">
    <div class="adm-modal-backdrop" data-modal-close></div>
    <div class="adm-modal-panel">
        <button class="adm-modal-close" type="button" data-modal-close><i class="fa-solid fa-xmark"></i></button>
        <h3>Lead Baru</h3>

        <form method="POST" action="{{ route('admin.crm.store') }}">
            @csrf
            @include('admin.crm._form', ['leadItem' => null])
            <div class="adm-form-actions">
                <button class="adm-btn adm-btn-lime" type="submit"><i class="fa-solid fa-check"></i> Simpan Lead</button>
                <button class="adm-btn adm-btn-ghost" type="button" data-modal-close>Batal</button>
            </div>
        </form>
    </div>
</div>

@endsection
