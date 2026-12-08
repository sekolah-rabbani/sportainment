@extends('layouts.app')

@section('title', $lapangan->displayName().' — Sportainment Rabbani')
@section('meta_description', 'Pilih tanggal dan sesi untuk '.$lapangan->displayName().' di Sportainment Rabbani, lalu lanjutkan ke checkout.')

@php
    $namaAktivitas = $lapangan->displayName();
    $placeholder = 'assets/img/placeholder/court.svg';

    // Hanya pakai gambar yang benar-benar ada di folder assets.
    $gallery = collect([$lapangan->img_1, $lapangan->img_2, $lapangan->img_3])
        ->filter()
        ->filter(fn ($path) => file_exists(base_path($path)))
        ->values()
        ->all();
@endphp

@section('content')

<section class="page-hero">
    <p class="eyebrow"><i></i> BOOK YOUR SLOT</p>
    <h1>{{ strtoupper($namaAktivitas) }}<br><em>PICK YOUR TIME.</em></h1>
    <p>
        Pilih tanggal, lalu tentukan sesi yang masih tersedia. Slot yang sudah dipesan
        atau sedang dalam perawatan tidak dapat dipilih.
    </p>
</section>

<section class="detail-section">
    <div class="detail-layout">

        {{-- ============ MAIN ============ --}}
        <div class="detail-main">

            {{-- Gallery --}}
            <div class="detail-gallery">
                <figure class="gallery-main">
                    <img src="{{ asset($gallery[0] ?? $placeholder) }}"
                         alt="Foto {{ $namaAktivitas }} di Sportainment Rabbani">
                    <figcaption>{{ $namaAktivitas }}</figcaption>
                </figure>
                <figure class="gallery-thumb">
                    <img src="{{ asset($gallery[1] ?? $gallery[0] ?? $placeholder) }}"
                         alt="Detail area {{ $namaAktivitas }}" loading="lazy">
                </figure>
                <figure class="gallery-thumb">
                    <img src="{{ asset($gallery[2] ?? $gallery[0] ?? $placeholder) }}"
                         alt="Suasana bermain {{ $namaAktivitas }}" loading="lazy">
                </figure>
            </div>

            {{-- Date + session picker --}}
            <div class="panel">
                <div class="row-between mb-3">
                    <h2 class="panel-title mb-0">Pilih tanggal &amp; sesi</h2>
                    <span class="badge badge-available" id="weekdayBadge">WEEKDAY</span>
                </div>

                <div class="field mb-3">
                    <label for="dateSelected">TANGGAL BERMAIN</label>
                    <input type="date" id="dateSelected" name="dateSelected" required>
                </div>

                <div class="facility-tabs" role="tablist" aria-label="Pilih lapangan">
                    @foreach ($list_lapangan as $lapang)
                        <button type="button"
                                class="facility-tab {{ $loop->first ? 'active' : '' }}"
                                role="tab"
                                data-target="panel-{{ $lapang->id }}"
                                aria-selected="{{ $loop->first ? 'true' : 'false' }}">
                            {{ $lapang->nama }}
                        </button>
                    @endforeach
                </div>

                @foreach ($list_lapangan as $lapang)
                    <div class="session-panel" id="panel-{{ $lapang->id }}" @if (! $loop->first) hidden @endif>
                        <div class="session-grid">
                            @foreach ($sesi as $item)
                                @php
                                    $hargaWeekday = $item->sesi < 10
                                        ? $lapang->harga_weekday_perjam_1
                                        : $lapang->harga_weekday_perjam_2;
                                    $hargaWeekend = $item->sesi < 10
                                        ? $lapang->harga_weekend_perjam_1
                                        : $lapang->harga_weekend_perjam_2;
                                @endphp
                                <button type="button"
                                        class="session-btn"
                                        data-lapang="{{ $lapang->id }}"
                                        data-lapang-nama="{{ $lapang->nama }}"
                                        data-sesi="{{ $item->sesi }}"
                                        data-jam-mulai="{{ substr($item->jam_mulai, 0, 5) }}"
                                        data-jam-selesai="{{ substr($item->jam_selesai, 0, 5) }}"
                                        data-harga-weekday="{{ (int) $hargaWeekday }}"
                                        data-harga-weekend="{{ (int) $hargaWeekend }}">
                                    <span class="s-time">{{ substr($item->jam_mulai, 0, 5) }}–{{ substr($item->jam_selesai, 0, 5) }}</span>
                                    <span class="s-price" data-price>Rp {{ number_format($hargaWeekday, 0, ',', '.') }}</span>
                                    <span class="s-state" data-state>Sesi {{ $item->sesi }} • Tersedia</span>
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endforeach

                <p class="text-muted mt-3" style="font-size:11px">
                    Harga mengikuti hari yang dipilih. Sesi yang jam mulainya sudah lewat
                    pada hari ini otomatis tidak dapat dipilih.
                </p>
            </div>

            {{-- Info --}}
            <div class="panel">
                <h2 class="panel-title">Tentang {{ $namaAktivitas }}</h2>
                <p style="font-size:12px;line-height:1.8;color:var(--muted)">
                    {{ $namaAktivitas }} tersedia di Sportainment Rabbani Arena, Bandung.
                    Pilih lapangan dan sesi yang kamu inginkan, lalu lanjutkan ke checkout
                    untuk melengkapi data pemesanan. Pembayaran DP dilakukan setelah
                    pesanan dikonfirmasi oleh tim kami.
                </p>
                <div class="facility-list mt-3">
                    <div>
                        <span>01</span>
                        <b>Pilih sesi</b>
                        <small>Satu sesi = satu jam bermain</small>
                    </div>
                    <div>
                        <span>02</span>
                        <b>Konfirmasi</b>
                        <small>Lengkapi data lalu kirim pesanan</small>
                    </div>
                    <div>
                        <span>03</span>
                        <b>Bayar DP</b>
                        <small>DP 30% agar slot masuk jadwal</small>
                    </div>
                </div>
            </div>
        </div>

        {{-- ============ SUMMARY ============ --}}
        <aside class="panel cart-summary">
            <h2 class="panel-title">Ringkasan</h2>

            <div class="cart-items" id="cartItems">
                <p class="text-muted" style="font-size:11px">Belum ada sesi dipilih.</p>
            </div>

            <div class="summary-row">
                <span>Tanggal</span>
                <b id="summaryDate">—</b>
            </div>
            <div class="summary-row">
                <span>Jumlah sesi</span>
                <b id="summaryCount">0</b>
            </div>
            <div class="summary-row total">
                <span>Total</span>
                <b id="summaryTotal">Rp 0</b>
            </div>

            <form action="{{ route('checkout') }}" method="POST" id="checkoutForm">
                @csrf
                <input type="hidden" id="isWeekend" name="isWeekend" value="0">
                <input type="hidden" id="dateSelectedHidden" name="dateSelected" value="">
                <input type="hidden" id="cart" name="cart" value="[]">

                @auth
                    <button type="submit" class="btn btn-dark btn-block mt-3" id="checkoutBtn" disabled>
                        LANJUT KE CHECKOUT <span aria-hidden="true">↗</span>
                    </button>
                @else
                    <a href="{{ route('login') }}" class="btn btn-orange btn-block mt-3">
                        MASUK UNTUK BOOKING <span aria-hidden="true">↗</span>
                    </a>
                @endauth
            </form>

            <p class="text-muted mt-2" style="font-size:10px;line-height:1.7">
                Slot belum terkunci sampai pesanan dikonfirmasi. DP minimal 30% dari total sewa.
            </p>
        </aside>
    </div>
</section>

@endsection

@push('scripts')
<script>
(function () {
    'use strict';

    var dateInput = document.getElementById('dateSelected');
    var dateHidden = document.getElementById('dateSelectedHidden');
    var weekendInput = document.getElementById('isWeekend');
    var cartInput = document.getElementById('cart');
    var cartItems = document.getElementById('cartItems');
    var summaryDate = document.getElementById('summaryDate');
    var summaryCount = document.getElementById('summaryCount');
    var summaryTotal = document.getElementById('summaryTotal');
    var checkoutBtn = document.getElementById('checkoutBtn');
    var weekdayBadge = document.getElementById('weekdayBadge');
    var tabs = document.querySelectorAll('.facility-tab');
    var panels = document.querySelectorAll('.session-panel');
    var buttons = document.querySelectorAll('.session-btn');

    var cart = [];
    var bookedMap = {};

    // Waktu "sekarang" mengikuti zona operasional arena (WIB / UTC+7),
    // bukan zona waktu browser pengunjung.
    var WIB_OFFSET_MINUTES = 7 * 60;

    function pad(n) { return String(n).padStart(2, '0'); }

    function isoDate(d) {
        return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate());
    }

    /** Tanggal & jam sekarang dalam WIB. */
    function nowWib() {
        var utc = new Date();
        return new Date(utc.getTime() + (WIB_OFFSET_MINUTES + utc.getTimezoneOffset()) * 60000);
    }

    function rupiah(n) {
        return 'Rp ' + Number(n || 0).toLocaleString('id-ID');
    }

    function isWeekendDate(str) {
        if (!str) return false;
        var d = new Date(str + 'T00:00:00');
        var day = d.getDay();
        return day === 0 || day === 6;
    }

    /* ---------- tabs ---------- */
    tabs.forEach(function (tab) {
        tab.addEventListener('click', function () {
            tabs.forEach(function (t) {
                t.classList.remove('active');
                t.setAttribute('aria-selected', 'false');
            });
            tab.classList.add('active');
            tab.setAttribute('aria-selected', 'true');

            panels.forEach(function (p) {
                p.hidden = p.id !== tab.dataset.target;
            });
        });
    });

    /* ---------- price + availability refresh ---------- */
    function refreshButtons() {
        var weekend = isWeekendDate(dateInput.value);
        weekendInput.value = weekend ? '1' : '0';
        dateHidden.value = dateInput.value || '';

        if (weekdayBadge) {
            weekdayBadge.textContent = weekend ? 'WEEKEND' : 'WEEKDAY';
            weekdayBadge.className = 'badge ' + (weekend ? 'badge-pending' : 'badge-available');
        }

        var now = nowWib();
        var todayStr = isoDate(now);
        var currentHour = now.getHours();

        buttons.forEach(function (btn) {
            var price = weekend ? btn.dataset.hargaWeekend : btn.dataset.hargaWeekday;
            var priceEl = btn.querySelector('[data-price]');
            var stateEl = btn.querySelector('[data-state]');
            var sesi = btn.dataset.sesi;
            var jamMulai = btn.dataset.jamMulai;

            priceEl.textContent = rupiah(price);

            var key = dateInput.value + '|' + btn.dataset.lapang + '|' + sesi;
            var isBooked = bookedMap[key];

            // Tanggal lampau, atau hari ini tapi jam mulainya sudah lewat.
            var isPast = dateInput.value < todayStr
                || (dateInput.value === todayStr && parseInt(jamMulai.split(':')[0], 10) <= currentHour);

            var inCart = cart.some(function (c) {
                return c.id_lapang === btn.dataset.lapang && c.id_sesi === sesi;
            });

            btn.disabled = Boolean(isBooked) || isPast;
            btn.classList.toggle('is-selected', inCart && !btn.disabled);

            if (isBooked) {
                stateEl.textContent = 'Sesi ' + sesi + ' • Sudah dipesan';
            } else if (isPast) {
                stateEl.textContent = 'Sesi ' + sesi + ' • Sudah lewat';
            } else if (inCart) {
                stateEl.textContent = 'Sesi ' + sesi + ' • Dipilih';
            } else {
                stateEl.textContent = 'Sesi ' + sesi + ' • Tersedia';
            }
        });
    }

    /* ---------- cart ---------- */
    function renderCart() {
        if (!cart.length) {
            cartItems.innerHTML = '<p class="text-muted" style="font-size:11px">Belum ada sesi dipilih.</p>';
        } else {
            cartItems.innerHTML = cart.map(function (item, idx) {
                return '<div class="cart-item">' +
                    '<div><b>' + item.nama_lapang + '</b>' +
                    '<small>Sesi ' + item.id_sesi + ' • ' + item.jam_mulai + '–' + item.jam_selesai + '</small></div>' +
                    '<div style="display:flex;align-items:center;gap:8px">' +
                    '<span class="ci-price">' + rupiah(item.price) + '</span>' +
                    '<button type="button" data-idx="' + idx + '" aria-label="Hapus sesi">&times;</button>' +
                    '</div></div>';
            }).join('');

            cartItems.querySelectorAll('button[data-idx]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    cart.splice(Number(btn.dataset.idx), 1);
                    syncCart();
                });
            });
        }

        var total = cart.reduce(function (sum, item) { return sum + Number(item.price); }, 0);
        summaryCount.textContent = cart.length;
        summaryTotal.textContent = rupiah(total);
        summaryDate.textContent = dateInput.value || '—';
        cartInput.value = JSON.stringify(cart);

        if (checkoutBtn) checkoutBtn.disabled = cart.length === 0;
    }

    function syncCart() {
        refreshButtons();
        renderCart();
    }

    /* ---------- add / remove ---------- */
    buttons.forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (btn.disabled) return;

            if (!dateInput.value) {
                alert('Pilih tanggal terlebih dahulu.');
                return;
            }

            var weekend = isWeekendDate(dateInput.value);
            var price = Number(weekend ? btn.dataset.hargaWeekend : btn.dataset.hargaWeekday);
            var idLapang = btn.dataset.lapang;
            var sesi = btn.dataset.sesi;

            var existing = cart.findIndex(function (c) {
                return c.id_lapang === idLapang && c.id_sesi === sesi;
            });

            if (existing >= 0) {
                cart.splice(existing, 1);
            } else {
                cart.push({
                    id_lapang: idLapang,
                    id_sesi: sesi,
                    id_booking: 'SAR' + dateInput.value.replace(/-/g, '') + idLapang + sesi + Math.floor(Math.random() * 1000),
                    nama_lapang: btn.dataset.lapangNama,
                    tanggal: dateInput.value,
                    isWeekend: weekend,
                    price: price,
                    jam_mulai: btn.dataset.jamMulai,
                    jam_selesai: btn.dataset.jamSelesai
                });
            }

            syncCart();
        });
    });

    /* ---------- booked slots ---------- */
    function loadBooked() {
        if (!dateInput.value) return;

        bookedMap = {};

        fetch('/jadwal-harian/' + dateInput.value, {
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        })
            .then(function (res) { return res.ok ? res.json() : []; })
            .then(function (rows) {
                (rows || []).forEach(function (row) {
                    if (row.order) {
                        bookedMap[dateInput.value + '|' + row.id_lapangan + '|' + row.id_sesi] = true;
                    }
                });
            })
            .catch(function () { /* biarkan kosong */ })
            .then(function () {
                refreshButtons();
            });
    }

    /* ---------- init ---------- */
    var today = nowWib();
    dateInput.min = isoDate(today);
    dateInput.value = isoDate(today);

    dateInput.addEventListener('change', function () {
        cart = [];
        loadBooked();
        syncCart();
    });

    loadBooked();
    syncCart();
})();
</script>
@endpush
