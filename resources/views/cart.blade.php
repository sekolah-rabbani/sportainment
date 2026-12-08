@extends('layouts.app')

@section('title', 'Checkout — Sportainment Rabbani')
@section('meta_description', 'Periksa kembali sesi yang kamu pilih, terapkan kode diskon, lalu kirim pesanan booking Sportainment Rabbani.')

@php
    $user = auth()->user();
    $total = collect($data)->sum('price');
@endphp

@section('content')

<section class="page-hero">
    <p class="eyebrow"><i></i> ALMOST THERE</p>
    <h1>CHECK YOUR<br><em>BOOKING.</em></h1>
    <p>
        Periksa kembali sesi yang kamu pilih, terapkan kode diskon bila ada,
        lalu kirim pesanan. Slot belum terkunci sampai pesanan dikonfirmasi.
    </p>
</section>

<section class="detail-section">
    <div class="cart-layout">

        {{-- ============ LEFT ============ --}}
        <div class="detail-main">

            {{-- Pemesan --}}
            <div class="panel">
                <h2 class="panel-title">Data pemesan</h2>
                <dl class="mb-0">
                    <div class="detail-row">
                        <dt>Nama lengkap</dt>
                        <dd>{{ $user->name }}</dd>
                    </div>
                    <div class="detail-row">
                        <dt>Email</dt>
                        <dd>{{ $user->email }}</dd>
                    </div>
                    <div class="detail-row">
                        <dt>No. HP / WhatsApp</dt>
                        <dd>
                            @if ($user->no_hp)
                                {{ $user->no_hp }}
                            @else
                                <span class="badge badge-danger">BELUM DIISI</span>
                            @endif
                        </dd>
                    </div>
                </dl>

                @if (! $user->no_hp)
                    <p class="text-muted mt-2" style="font-size:11px;line-height:1.7">
                        Nomor WhatsApp wajib diisi sebelum booking agar konfirmasi pembayaran
                        bisa dikirim.
                    </p>
                    <a href="{{ route('profile') }}" class="btn btn-orange btn-sm mt-2">
                        LENGKAPI PROFIL <span aria-hidden="true">↗</span>
                    </a>
                @endif
            </div>

            {{-- Item --}}
            <div class="panel">
                <div class="row-between mb-3">
                    <h2 class="panel-title mb-0">Sesi dipilih</h2>
                    <span class="badge badge-pending">{{ count($data) }} SESI</span>
                </div>

                @if (count($data))
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Lapangan</th>
                                    <th>Tanggal</th>
                                    <th>Sesi</th>
                                    <th>Harga</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody id="cartBody">
                                @foreach ($data as $idx => $item)
                                    <tr id="row-{{ $item['id_booking'] }}">
                                        <td><b>{{ $item['nama_lapang'] }}</b></td>
                                        <td>{{ \Carbon\Carbon::parse($item['tanggal'])->format('d M Y') }}</td>
                                        <td>
                                            Sesi {{ $item['id_sesi'] }}
                                            <br><small class="text-muted">{{ $item['jam_mulai'] }}–{{ $item['jam_selesai'] }}</small>
                                        </td>
                                        <td><b>Rp {{ number_format($item['price'], 0, ',', '.') }}</b></td>
                                        <td>
                                            <button type="button"
                                                    class="btn btn-sm btn-outline"
                                                    onclick="remove_cart('{{ $idx }}', '{{ $item['id_booking'] }}')">
                                                HAPUS
                                            </button>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="empty-state">
                        <h3>Belum ada sesi</h3>
                        <p>Pilih lapangan dan sesi terlebih dahulu sebelum checkout.</p>
                        <a href="{{ route('home') }}#activities" class="btn btn-dark">
                            PILIH AKTIVITAS <span aria-hidden="true">↗</span>
                        </a>
                    </div>
                @endif
            </div>
        </div>

        {{-- ============ SUMMARY ============ --}}
        <aside class="panel cart-summary">
            <h2 class="panel-title">Ringkasan biaya</h2>

            <div class="summary-row">
                <span>Total harga</span>
                <b id="total_harga">Rp {{ number_format($total, 0, ',', '.') }}</b>
            </div>

            <div class="discount-row">
                <input type="text" id="diskon" name="diskon" placeholder="Kode diskon" autocomplete="off">
                <button type="button" class="btn btn-sm btn-lime" onclick="check_diskon()">PAKAI</button>
            </div>

            <div class="summary-row">
                <span>Diskon</span>
                <b id="rpdiskon">Rp 0</b>
            </div>

            <div class="summary-row total">
                <span>Grand total</span>
                <b id="rptotal">Rp {{ number_format($total, 0, ',', '.') }}</b>
            </div>

            @if ($user->no_hp && count($data))
                <form action="{{ route('booking.store') }}" method="POST" id="bookingForm">
                    @csrf
                    <input type="hidden" name="data" id="data" value="{{ json_encode($data) }}">
                    <input type="hidden" name="fix_total" id="fix_total" value="{{ $total }}">
                    <input type="hidden" name="fix_diskon" id="fix_diskon" value="0">
                    <button type="submit" class="btn btn-dark btn-block mt-3">
                        KIRIM PESANAN <span aria-hidden="true">↗</span>
                    </button>
                </form>
            @elseif (count($data))
                <a href="{{ route('profile') }}" class="btn btn-orange btn-block mt-3">
                    LENGKAPI PROFIL DULU <span aria-hidden="true">↗</span>
                </a>
            @endif

            <p class="text-muted mt-2" style="font-size:10px;line-height:1.7">
                DP minimal 30% dari total sewa. Slot masuk jadwal setelah pembayaran
                dikonfirmasi oleh tim kami.
            </p>
        </aside>
    </div>
</section>

@endsection

@push('scripts')
<script>
    var arr_data = @json($data);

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

    function recalc() {
        var total = arr_data.reduce(function (sum, item) { return sum + Number(item.price); }, 0);

        document.getElementById('total_harga').textContent = rupiah(total);
        document.getElementById('rptotal').textContent = rupiah(total);
        document.getElementById('rpdiskon').textContent = 'Rp 0';
        document.getElementById('fix_total').value = total;
        document.getElementById('fix_diskon').value = 0;
        document.getElementById('data').value = JSON.stringify(arr_data);
        document.getElementById('diskon').value = '';
    }

    function remove_cart(idx, id_booking) {
        if (!confirm('Hapus sesi ini dari pesanan?')) return;

        var row = document.getElementById('row-' + id_booking);
        if (row) row.remove();

        arr_data = arr_data.filter(function (item) {
            return item.id_booking !== id_booking;
        });

        recalc();

        if (!arr_data.length) {
            window.location.reload();
        }
    }

    function check_diskon() {
        var kode = document.getElementById('diskon').value.trim();
        var total = Number(document.getElementById('fix_total').value);

        if (!kode) {
            alert('Masukkan kode diskon terlebih dahulu.');
            return;
        }

        fetch('/diskon?diskon=' + encodeURIComponent(kode), {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        })
            .then(function (res) { return res.text(); })
            .then(function (raw) {
                var response = null;

                try {
                    response = JSON.parse(raw);
                } catch (e) {
                    response = null;
                }

                if (!response || !response.persentase) {
                    alert('Kode diskon tidak ditemukan.');
                    document.getElementById('rpdiskon').textContent = 'Rp 0';
                    document.getElementById('fix_diskon').value = 0;
                    document.getElementById('rptotal').textContent = rupiah(total);
                    return;
                }

                var potongan = Math.round(response.persentase * total / 100);

                if (response.maks_potongan && potongan > Number(response.maks_potongan)) {
                    potongan = Number(response.maks_potongan);
                }

                document.getElementById('rpdiskon').textContent = rupiah(potongan);
                document.getElementById('fix_diskon').value = potongan;
                document.getElementById('rptotal').textContent = rupiah(total - potongan);
            })
            .catch(function () {
                alert('Gagal memeriksa kode diskon. Coba lagi.');
            });
    }
</script>
@endpush
