@extends('admin.layouts.app')

@section('title', 'Lapangan')
@section('crumb', 'Operasional')
@section('heading', 'Lapangan')

@section('content')

<div class="adm-page-head">
    <div>
        <h2>Master <em>Lapangan</em></h2>
        <p>Atur nama, jenis, harga, status operasional, dan foto yang tampil di halaman publik.</p>
    </div>
    <div class="adm-page-actions">
        <a class="adm-btn adm-btn-lime" href="{{ route('admin.lapangan.create') }}">
            <i class="fa-solid fa-plus"></i> Tambah Lapangan
        </a>
    </div>
</div>

<div class="adm-card">
    <div class="adm-card-head">
        <h3>Daftar Lapangan</h3>
        <small>{{ $lapangan->count() }} unit</small>
    </div>

    @if ($lapangan->count())
        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead>
                    <tr>
                        <th>Foto</th>
                        <th>Nama</th>
                        <th>Jenis</th>
                        <th>Harga Weekday</th>
                        <th>Harga Weekend</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($lapangan as $lap)
                        <tr>
                            <td>
                                @if ($lap->img_1)
                                    <img class="thumb" src="{{ asset($lap->img_1) }}" alt="{{ $lap->nama }}">
                                @else
                                    <div class="thumb" style="display:grid;place-items:center;background:rgba(226,232,240,.8);font-size:9px;color:var(--muted)">kosong</div>
                                @endif
                            </td>
                            <td class="strong">
                                {{ $lap->nama }}
                                <div style="font-size:10px;color:var(--muted);font-weight:400">urutan {{ $lap->urutan }}</div>
                            </td>
                            <td>{{ $lap->jenisLabel() }}</td>
                            <td class="num" style="font-size:11px">
                                Rp {{ number_format((int) $lap->harga_weekday_perjam_1, 0, ',', '.') }}<br>
                                <span style="color:var(--muted)">Rp {{ number_format((int) $lap->harga_weekday_perjam_2, 0, ',', '.') }}</span>
                            </td>
                            <td class="num" style="font-size:11px">
                                Rp {{ number_format((int) $lap->harga_weekend_perjam_1, 0, ',', '.') }}<br>
                                <span style="color:var(--muted)">Rp {{ number_format((int) $lap->harga_weekend_perjam_2, 0, ',', '.') }}</span>
                            </td>
                            <td>
                                @if ((int) $lap->status === 1)
                                    <span class="adm-badge adm-badge-ok">Aktif</span>
                                @else
                                    <span class="adm-badge adm-badge-muted">Nonaktif</span>
                                @endif
                            </td>
                            <td>
                                <div class="actions">
                                    <a class="adm-btn adm-btn-sm" href="{{ route('admin.lapangan.edit', $lap->id) }}">
                                        <i class="fa-solid fa-pen"></i>
                                    </a>
                                    <form method="POST" action="{{ route('admin.lapangan.toggle', $lap->id) }}">
                                        @csrf @method('PUT')
                                        <button class="adm-btn adm-btn-ghost adm-btn-sm" type="submit" title="Aktif / nonaktif">
                                            <i class="fa-solid fa-power-off"></i>
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.lapangan.destroy', $lap->id) }}"
                                          data-confirm="Hapus lapangan {{ $lap->nama }}?">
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
    @else
        <div class="adm-empty">
            <i class="fa-solid fa-layer-group"></i>
            <h4>Belum ada lapangan</h4>
            <p>Tambahkan lapangan pertama untuk mulai menerima booking.</p>
        </div>
    @endif
</div>

@endsection
