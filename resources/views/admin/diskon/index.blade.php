@extends('admin.layouts.app')

@section('title', 'Voucher')
@section('crumb', 'Konten')
@section('heading', 'Voucher Diskon')

@section('content')

<div class="adm-page-head">
    <div>
        <h2>Kelola <em>Voucher</em></h2>
        <p>Kode diskon dipakai pelanggan di halaman checkout. Batas potongan mencegah diskon berlebihan.</p>
    </div>
    <div class="adm-page-actions">
        <button class="adm-btn adm-btn-lime" type="button" data-modal-open="modalVoucher">
            <i class="fa-solid fa-plus"></i> Voucher Baru
        </button>
    </div>
</div>

<div class="adm-card">
    <div class="adm-card-head">
        <h3>Daftar Voucher</h3>
        <small>{{ $diskon->count() }} kode</small>
    </div>

    @if ($diskon->count())
        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama</th>
                        <th>Diskon</th>
                        <th>Maks Potongan</th>
                        <th>Limit</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($diskon as $item)
                        <tr>
                            <td class="strong">{{ $item->kode_diskon }}</td>
                            <td>{{ $item->nama_diskon }}</td>
                            <td>{{ (int) $item->persentase }}%</td>
                            <td class="num">Rp {{ number_format((int) $item->maks_potongan, 0, ',', '.') }}</td>
                            <td>{{ (int) $item->limit }}x</td>
                            <td>
                                @if ((int) $item->status === 1)
                                    <span class="adm-badge adm-badge-ok">Aktif</span>
                                @else
                                    <span class="adm-badge adm-badge-muted">Nonaktif</span>
                                @endif
                            </td>
                            <td>
                                <div class="actions">
                                    <button class="adm-btn adm-btn-ghost adm-btn-sm" type="button"
                                            data-modal-open="modalEditVoucher{{ $item->id }}">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                    <form method="POST" action="{{ route('admin.diskon.toggle', $item->id) }}">
                                        @csrf @method('PUT')
                                        <button class="adm-btn adm-btn-ghost adm-btn-sm" type="submit" title="Aktif / nonaktif">
                                            <i class="fa-solid fa-power-off"></i>
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.diskon.destroy', $item->id) }}"
                                          data-confirm="Hapus voucher {{ $item->kode_diskon }}?">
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
            <i class="fa-solid fa-ticket"></i>
            <h4>Belum ada voucher</h4>
            <p>Buat kode diskon pertama untuk menarik pelanggan baru.</p>
        </div>
    @endif
</div>

<div class="adm-modal" id="modalVoucher">
    <div class="adm-modal-backdrop" data-modal-close></div>
    <div class="adm-modal-panel">
        <button class="adm-modal-close" type="button" data-modal-close><i class="fa-solid fa-xmark"></i></button>
        <h3>Voucher Baru</h3>

        <form method="POST" action="{{ route('admin.diskon.store') }}">
            @csrf
            @include('admin.diskon._form', ['voucher' => null])
            <div class="adm-form-actions">
                <button class="adm-btn adm-btn-lime" type="submit"><i class="fa-solid fa-check"></i> Simpan</button>
                <button class="adm-btn adm-btn-ghost" type="button" data-modal-close>Batal</button>
            </div>
        </form>
    </div>
</div>

@foreach ($diskon as $item)
    <div class="adm-modal" id="modalEditVoucher{{ $item->id }}">
        <div class="adm-modal-backdrop" data-modal-close></div>
        <div class="adm-modal-panel">
            <button class="adm-modal-close" type="button" data-modal-close><i class="fa-solid fa-xmark"></i></button>
            <h3>Edit {{ $item->kode_diskon }}</h3>

            <form method="POST" action="{{ route('admin.diskon.update', $item->id) }}">
                @csrf @method('PUT')
                @include('admin.diskon._form', ['voucher' => $item])
                <div class="adm-form-actions">
                    <button class="adm-btn adm-btn-lime" type="submit"><i class="fa-solid fa-check"></i> Simpan</button>
                    <button class="adm-btn adm-btn-ghost" type="button" data-modal-close>Batal</button>
                </div>
            </form>
        </div>
    </div>
@endforeach

@endsection
