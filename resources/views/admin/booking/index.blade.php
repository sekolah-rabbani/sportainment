@extends('admin.layouts.app')

@section('title', 'Booking')
@section('crumb', 'Operasional')
@section('heading', 'Booking & Approval')

@section('content')

<div class="adm-page-head">
    <div>
        <h2>Kelola <em>Booking</em></h2>
        <p>Setujui, tolak, dan verifikasi pembayaran. Slot otomatis terkunci saat booking disetujui.</p>
    </div>
    <div class="adm-page-actions">
        <a class="adm-btn adm-btn-lime" href="{{ route('admin.booking.create') }}">
            <i class="fa-solid fa-plus"></i> Booking Manual
        </a>
    </div>
</div>

<div class="adm-card">
    <form class="adm-filters" method="GET" action="{{ route('admin.booking.index') }}">
        <div class="adm-field">
            <label for="q">Cari</label>
            <input type="text" id="q" name="q" value="{{ $cari }}" placeholder="Kode, nama, atau no HP">
        </div>
        <div class="adm-field">
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="semua" @selected($status === 'semua')>Semua ({{ $hitung['semua'] }})</option>
                <option value="menunggu" @selected($status === 'menunggu')>Menunggu ({{ $hitung['menunggu'] }})</option>
                <option value="disetujui" @selected($status === 'disetujui')>Disetujui ({{ $hitung['disetujui'] }})</option>
                <option value="ditolak" @selected($status === 'ditolak')>Ditolak ({{ $hitung['ditolak'] }})</option>
                <option value="belum_bayar" @selected($status === 'belum_bayar')>Belum bayar ({{ $hitung['belum_bayar'] }})</option>
            </select>
        </div>
        <div class="adm-field">
            <label for="dari">Dari tanggal</label>
            <input type="date" id="dari" name="dari" value="{{ $dari }}">
        </div>
        <div class="adm-field">
            <label for="sampai">Sampai</label>
            <input type="date" id="sampai" name="sampai" value="{{ $sampai }}">
        </div>
        <button class="adm-btn" type="submit"><i class="fa-solid fa-filter"></i> Terapkan</button>
        <a class="adm-btn adm-btn-ghost" href="{{ route('admin.booking.index') }}">Reset</a>
    </form>

    @if ($order->count())
        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Penyewa</th>
                        <th>Slot</th>
                        <th>Total</th>
                        <th>Approval</th>
                        <th>Bayar</th>
                        <th>Dibuat</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($order as $item)
                        <tr>
                            <td class="strong">{{ $item->id }}</td>
                            <td>
                                {{ $item->nama_penyewa }}
                                <div style="font-size:10px;color:var(--muted)">{{ $item->no_hp ?: '—' }}</div>
                            </td>
                            <td>
                                {{ $item->orderDetail->count() }} sesi
                                @if ($item->orderDetail->first())
                                    <div style="font-size:10px;color:var(--muted)">
                                        {{ \Carbon\Carbon::parse($item->orderDetail->first()->tgl_mulai)->format('d M Y') }}
                                    </div>
                                @endif
                            </td>
                            <td class="num">Rp {{ number_format($item->totalBayar(), 0, ',', '.') }}</td>
                            <td>
                                @if ((int) $item->status_approval === 1)
                                    <span class="adm-badge adm-badge-warn">Menunggu</span>
                                @elseif ((int) $item->status_approval === 2)
                                    <span class="adm-badge adm-badge-ok">Disetujui</span>
                                @else
                                    <span class="adm-badge adm-badge-danger">Ditolak</span>
                                @endif
                            </td>
                            <td>
                                @if ((int) $item->status_bayar === 0)
                                    <span class="adm-badge adm-badge-muted">Belum bayar</span>
                                @elseif ((int) $item->status_bayar === 1)
                                    <span class="adm-badge adm-badge-info">DP</span>
                                @else
                                    <span class="adm-badge adm-badge-ok">Lunas</span>
                                @endif
                            </td>
                            <td style="font-size:11px;color:var(--muted)">
                                {{ $item->created_at ? $item->created_at->format('d M Y H:i') : '—' }}
                            </td>
                            <td>
                                <a class="adm-btn adm-btn-sm" href="{{ route('admin.booking.show', $item->id) }}">Detail</a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div style="margin-top:16px">{{ $order->links('pagination.admin') }}</div>
    @else
        <div class="adm-empty">
            <i class="fa-solid fa-receipt"></i>
            <h4>Tidak ada booking</h4>
            <p>Belum ada data yang cocok dengan filter ini.</p>
        </div>
    @endif
</div>

@endsection
