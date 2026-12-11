@extends('admin.layouts.app')

@section('title', 'Sesi & Harga')
@section('crumb', 'Operasional')
@section('heading', 'Sesi & Harga')

@section('content')

<div class="adm-page-head">
    <div>
        <h2>Master <em>Sesi</em></h2>
        <p>Sesi menentukan jam operasional yang muncul di kalender. Sesi 1–9 memakai harga kelompok 1, sesi 10–17 kelompok 2.</p>
    </div>
    <div class="adm-page-actions">
        <button class="adm-btn adm-btn-lime" type="button" data-modal-open="modalSesi">
            <i class="fa-solid fa-plus"></i> Tambah Sesi
        </button>
    </div>
</div>

<div class="adm-card">
    <div class="adm-card-head">
        <h3>Daftar Sesi</h3>
        <small>{{ $sesi->count() }} sesi</small>
    </div>

    <div class="adm-table-wrap">
        <table class="adm-table">
            <thead>
                <tr>
                    <th>Sesi</th>
                    <th>Kelompok</th>
                    <th>Jam</th>
                    <th>Status</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($sesi as $s)
                    <tr>
                        <td class="strong">Sesi {{ $s->sesi }}</td>
                        <td>
                            <span class="adm-badge {{ (int) $s->kel_sesi === 1 ? 'adm-badge-info' : 'adm-badge-violet' }}">
                                Kelompok {{ $s->kel_sesi }}
                            </span>
                        </td>
                        <td>{{ substr((string) $s->jam_mulai, 0, 5) }} – {{ substr((string) $s->jam_selesai, 0, 5) }}</td>
                        <td>
                            @if ((int) $s->status === 1)
                                <span class="adm-badge adm-badge-ok">Aktif</span>
                            @else
                                <span class="adm-badge adm-badge-muted">Nonaktif</span>
                            @endif
                        </td>
                        <td>
                            <div class="actions">
                                <button class="adm-btn adm-btn-ghost adm-btn-sm" type="button"
                                        data-modal-open="modalEditSesi{{ $s->id }}">
                                    <i class="fa-solid fa-pen"></i>
                                </button>
                                <form method="POST" action="{{ route('admin.sesi.toggle', $s->id) }}">
                                    @csrf @method('PUT')
                                    <button class="adm-btn adm-btn-ghost adm-btn-sm" type="submit" title="Aktif / nonaktif">
                                        <i class="fa-solid fa-power-off"></i>
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('admin.sesi.destroy', $s->id) }}"
                                      data-confirm="Hapus sesi {{ $s->sesi }}?">
                                    @csrf @method('DELETE')
                                    <button class="adm-btn adm-btn-danger adm-btn-sm" type="submit">
                                        <i class="fa-solid fa-trash"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="adm-modal" id="modalSesi">
    <div class="adm-modal-backdrop" data-modal-close></div>
    <div class="adm-modal-panel">
        <button class="adm-modal-close" type="button" data-modal-close><i class="fa-solid fa-xmark"></i></button>
        <h3>Tambah Sesi</h3>

        <form method="POST" action="{{ route('admin.sesi.store') }}">
            @csrf
            @include('admin.sesi._form', ['sesiItem' => null])
            <div class="adm-form-actions">
                <button class="adm-btn adm-btn-lime" type="submit"><i class="fa-solid fa-check"></i> Simpan</button>
                <button class="adm-btn adm-btn-ghost" type="button" data-modal-close>Batal</button>
            </div>
        </form>
    </div>
</div>

@foreach ($sesi as $s)
    <div class="adm-modal" id="modalEditSesi{{ $s->id }}">
        <div class="adm-modal-backdrop" data-modal-close></div>
        <div class="adm-modal-panel">
            <button class="adm-modal-close" type="button" data-modal-close><i class="fa-solid fa-xmark"></i></button>
            <h3>Edit Sesi {{ $s->sesi }}</h3>

            <form method="POST" action="{{ route('admin.sesi.update', $s->id) }}">
                @csrf @method('PUT')
                @include('admin.sesi._form', ['sesiItem' => $s])
                <div class="adm-form-actions">
                    <button class="adm-btn adm-btn-lime" type="submit"><i class="fa-solid fa-check"></i> Simpan</button>
                    <button class="adm-btn adm-btn-ghost" type="button" data-modal-close>Batal</button>
                </div>
            </form>
        </div>
    </div>
@endforeach

@endsection
