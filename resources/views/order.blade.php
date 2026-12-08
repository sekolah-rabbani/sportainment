@extends('layouts.app')

@section('title', 'Pesanan Saya — Sportainment Rabbani')
@section('meta_description', 'Lihat riwayat dan status pesanan booking Sportainment Rabbani Anda.')

@section('content')

<section class="page-hero">
    <p class="eyebrow"><i></i> YOUR BOOKINGS</p>
    <h1>PESANAN<br><em>SAYA.</em></h1>
    <p>Pantau status pembayaran dan detail setiap pesanan yang pernah kamu buat.</p>
</section>

<section class="detail-section">
    <div class="account-layout">
        @include('partials.account-nav')

        <div class="detail-main">
            <div class="panel">
                <div class="row-between mb-3">
                    <h2 class="panel-title mb-0">Riwayat pesanan</h2>
                    <span class="badge badge-pending">{{ $order->count() }} PESANAN</span>
                </div>

                @if ($order->count())
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>ID Order</th>
                                    <th>Status</th>
                                    <th>Total</th>
                                    <th>Diskon</th>
                                    <th>Total bayar</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($order as $item)
                                    <tr>
                                        <td><b>{{ $item->id }}</b></td>
                                        <td>
                                            @if ($item->status_bayar == 0)
                                                <span class="badge badge-pending">Menunggu konfirmasi</span>
                                            @elseif ($item->status_bayar == 1)
                                                <span class="badge badge-success">Pembayaran diterima</span>
                                            @else
                                                <span class="badge badge-booked">Status {{ $item->status_bayar }}</span>
                                            @endif
                                        </td>
                                        <td>Rp {{ number_format($item->total_harga, 0, ',', '.') }}</td>
                                        <td>Rp {{ number_format($item->diskon, 0, ',', '.') }}</td>
                                        <td><b>Rp {{ number_format($item->total_harga - $item->diskon, 0, ',', '.') }}</b></td>
                                        <td>
                                            <button type="button"
                                                    class="btn btn-sm btn-outline"
                                                    data-order-id="{{ $item->id }}"
                                                    onclick="detail_order('{{ $item->id }}')">
                                                DETAIL
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="empty-state">
                        <h3>Belum ada pesanan</h3>
                        <p>Kamu belum pernah melakukan booking. Yuk pilih aktivitas favoritmu.</p>
                        <a href="{{ route('home') }}#activities" class="btn btn-dark">
                            PILIH AKTIVITAS <span aria-hidden="true">↗</span>
                        </a>
                    </div>
                @endif
            </div>

            {{-- Detail pesanan (inline, tanpa modal) --}}
            <div class="panel" id="orderDetailPanel" hidden>
                <div class="row-between mb-3">
                    <h2 class="panel-title mb-0">Detail pesanan</h2>
                    <button type="button" class="btn btn-sm btn-outline" onclick="close_detail()">TUTUP</button>
                </div>

                <dl class="mb-0">
                    <div class="detail-row">
                        <dt>ID Order</dt>
                        <dd id="detailOrderId">—</dd>
                    </div>
                    <div class="detail-row">
                        <dt>Nama</dt>
                        <dd>{{ auth()->user()->name }}</dd>
                    </div>
                    <div class="detail-row">
                        <dt>Email</dt>
                        <dd>{{ auth()->user()->email }}</dd>
                    </div>
                    <div class="detail-row">
                        <dt>No. HP</dt>
                        <dd>{{ auth()->user()->no_hp ?: '—' }}</dd>
                    </div>
                </dl>

                <div class="table-wrap mt-3">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>Lapangan</th>
                                <th>Tanggal</th>
                                <th>Sesi</th>
                                <th>Harga</th>
                            </tr>
                        </thead>
                        <tbody id="listDetailOrder"></tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</section>

@endsection

@push('scripts')
<script>
    function addCommas(nStr) {
        nStr += '';
        var x = nStr.split('.');
        var x1 = x[0];
        var x2 = x.length > 1 ? '.' + x[1] : '';
        var rgx = /(\d+)(\d{3})/;
        while (rgx.test(x1)) {
            x1 = x1.replace(rgx, '$1' + '.' + '$2');
        }
        return x1 + x2;
    }

    function rupiah(n) {
        return 'Rp ' + addCommas(Number(n || 0));
    }

    function detail_order(id) {
        var panel = document.getElementById('orderDetailPanel');
        var body = document.getElementById('listDetailOrder');

        document.getElementById('detailOrderId').textContent = id;
        body.innerHTML = '<tr><td colspan="5">Memuat detail…</td></tr>';
        panel.hidden = false;
        panel.scrollIntoView({ behavior: 'smooth', block: 'start' });

        fetch('/order/detail/' + encodeURIComponent(id), {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        })
            .then(function (res) { return res.json(); })
            .then(function (rows) {
                if (!rows || !rows.length) {
                    body.innerHTML = '<tr><td colspan="5">Pesanan ini tidak memiliki rincian sesi (data lama). Hubungi tim kami bila perlu.</td></tr>';
                    return;
                }

                var total = 0;
                var diskon = 0;
                var html = '';

                rows.forEach(function (item, index) {
                    total += Number(item.total_harga_sewa || 0);
                    diskon = Number((item.order && item.order.diskon) || 0);

                    html += '<tr>' +
                        '<td>' + (index + 1) + '</td>' +
                        '<td><b>' + (item.lapangan ? item.lapangan.nama : '—') + '</b></td>' +
                        '<td>' + item.tgl_mulai + '</td>' +
                        '<td>Sesi ' + item.id_sesi + ' • ' + (item.sesi ? item.sesi.jam_mulai + '–' + item.sesi.jam_selesai : '—') + '</td>' +
                        '<td>' + rupiah(item.total_harga_sewa) + '</td>' +
                        '</tr>';
                });

                html += '<tr><td colspan="4"><b>Total harga</b></td><td><b>' + rupiah(total) + '</b></td></tr>';
                html += '<tr><td colspan="4"><b>Diskon</b></td><td><b>' + rupiah(diskon) + '</b></td></tr>';
                html += '<tr><td colspan="4"><b>Grand total</b></td><td><b>' + rupiah(total - diskon) + '</b></td></tr>';

                body.innerHTML = html;
            })
            .catch(function () {
                body.innerHTML = '<tr><td colspan="5">Gagal memuat detail pesanan.</td></tr>';
            });
    }

    function close_detail() {
        document.getElementById('orderDetailPanel').hidden = true;
    }
</script>
@endpush
