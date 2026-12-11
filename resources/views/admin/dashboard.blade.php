@extends('admin.layouts.app')

@section('title', 'Dashboard')
@section('crumb', 'Ringkasan')
@section('heading', 'Dashboard')

@section('content')

<div class="adm-page-head">
    <div>
        <h2>Selamat datang, <em>{{ \Illuminate\Support\Str::limit(auth()->user()->name, 18) }}</em></h2>
        <p>Ringkasan operasional arena hari ini — booking, okupansi, blokir jadwal, dan prospek CRM.</p>
    </div>
    <div class="adm-page-actions">
        <a class="adm-btn adm-btn-ghost" href="{{ route('admin.jadwal.index') }}">
            <i class="fa-solid fa-calendar-days"></i> Kelola Jadwal
        </a>
        <a class="adm-btn adm-btn-lime" href="{{ route('admin.booking.create') }}">
            <i class="fa-solid fa-plus"></i> Booking Manual
        </a>
    </div>
</div>

<div class="adm-stats">
    <div class="adm-stat accent-violet">
        <div class="label">Booking Bulan Ini</div>
        <div class="value">{{ number_format($bookingBulanIni) }}</div>
        <div class="hint">
            @if ($bookingBulanLalu > 0)
                {{ $bookingBulanIni >= $bookingBulanLalu ? '▲' : '▼' }}
                {{ abs(round(($bookingBulanIni - $bookingBulanLalu) / $bookingBulanLalu * 100)) }}% vs bulan lalu
            @else
                Total {{ number_format($totalBooking) }} booking
            @endif
        </div>
    </div>

    <div class="adm-stat">
        <div class="label">Pendapatan Bulan Ini</div>
        <div class="value" style="font-size:24px">Rp {{ number_format($pendapatanBulanIni, 0, ',', '.') }}</div>
        <div class="hint">Dari booking yang sudah disetujui</div>
    </div>

    <div class="adm-stat">
        <div class="label">Menunggu Approval</div>
        <div class="value">{{ number_format($menunggu) }}</div>
        <div class="hint">{{ $belumBayar }} booking belum bayar</div>
    </div>

    <div class="adm-stat accent-lime">
        <div class="label">Okupansi 7 Hari</div>
        <div class="value">{{ $ringkasan['counts']['booked'] + $ringkasan['counts']['pending'] }}</div>
        <div class="hint">dari {{ number_format($ringkasan['total']) }} slot tersedia</div>
    </div>

    <div class="adm-stat">
        <div class="label">Lapangan Aktif</div>
        <div class="value">{{ $lapanganAktif }}<span style="font-size:16px;color:var(--muted)">/{{ $lapanganTotal }}</span></div>
        <div class="hint">Siap dioperasikan</div>
    </div>

    <div class="adm-stat">
        <div class="label">Pelanggan</div>
        <div class="value">{{ number_format($totalUser) }}</div>
        <div class="hint">+{{ $userBaru }} bulan ini</div>
    </div>
</div>

<div class="adm-grid adm-grid-side">
    <div>
        <div class="adm-card">
            <div class="adm-card-head">
                <h3>Tren Booking 14 Hari</h3>
                <small>Jumlah booking &amp; nilai transaksi</small>
            </div>
            <div class="adm-chart">
                <canvas id="chartTren"></canvas>
            </div>
        </div>

        <div class="adm-card">
            <div class="adm-card-head">
                <h3>Okupansi 7 Hari ke Depan</h3>
                <small>Slot terisi dibanding total slot</small>
            </div>
            <div class="adm-chart" style="height:200px">
                <canvas id="chartOkupansi"></canvas>
            </div>
        </div>

        <div class="adm-card">
            <div class="adm-card-head">
                <h3>Menunggu Persetujuan</h3>
                <a class="adm-btn adm-btn-ghost adm-btn-sm" href="{{ route('admin.booking.index', ['status' => 'menunggu']) }}">
                    Lihat semua
                </a>
            </div>

            @if ($approvalTerbaru->count())
                <div class="adm-table-wrap">
                    <table class="adm-table">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Penyewa</th>
                                <th>Slot</th>
                                <th>Total</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($approvalTerbaru as $item)
                                <tr>
                                    <td class="strong">{{ $item->id }}</td>
                                    <td>
                                        {{ $item->nama_penyewa }}
                                        <div style="font-size:10px;color:var(--muted)">{{ $item->no_hp ?: '—' }}</div>
                                    </td>
                                    <td>{{ $item->orderDetail->count() }} sesi</td>
                                    <td class="num">Rp {{ number_format($item->totalBayar(), 0, ',', '.') }}</td>
                                    <td>
                                        <a class="adm-btn adm-btn-sm" href="{{ route('admin.booking.show', $item->id) }}">
                                            Detail
                                        </a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="adm-empty">
                    <i class="fa-solid fa-circle-check"></i>
                    <h4>Tidak ada antrean</h4>
                    <p>Semua booking sudah diproses.</p>
                </div>
            @endif
        </div>
    </div>

    <div>
        <div class="adm-card">
            <div class="adm-card-head">
                <h3>Blokir Jadwal Aktif</h3>
                <a class="adm-btn adm-btn-ghost adm-btn-sm" href="{{ route('admin.jadwal.index') }}">Kelola</a>
            </div>

            @if ($blokMendatang->count())
                <div class="adm-timeline">
                    @foreach ($blokMendatang as $item)
                        <div class="adm-timeline-item">
                            <strong>{{ $item->judul }}</strong>
                            <small>
                                {{ $item->labelTipe() }} • {{ $item->labelTarget() }}
                            </small>
                            <p>
                                {{ $item->tgl_mulai->format('d M') }}–{{ $item->tgl_selesai->format('d M Y') }}
                                • {{ $item->labelJam() }}
                            </p>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="adm-empty">
                    <i class="fa-solid fa-calendar-check"></i>
                    <h4>Belum ada blokir</h4>
                    <p>Semua slot mengikuti jadwal normal.</p>
                </div>
            @endif
        </div>

        <div class="adm-card">
            <div class="adm-card-head">
                <h3>Lead CRM Baru</h3>
                <a class="adm-btn adm-btn-ghost adm-btn-sm" href="{{ route('admin.crm.index') }}">Buka CRM</a>
            </div>

            @if ($leadBaru->count())
                @foreach ($leadBaru as $lead)
                    <a class="adm-lead-card" href="{{ route('admin.crm.show', $lead->id) }}">
                        <b>{{ $lead->nama }}</b>
                        <small>{{ $lead->instansi ?: $lead->labelSumber() }}</small>
                        <div class="meta">
                            <span class="adm-badge adm-badge-info">{{ $lead->labelStatus() }}</span>
                            @if ($lead->no_hp)
                                <span class="adm-badge adm-badge-muted">{{ $lead->no_hp }}</span>
                            @endif
                        </div>
                    </a>
                @endforeach
            @else
                <div class="adm-empty">
                    <i class="fa-solid fa-handshake"></i>
                    <h4>Belum ada lead</h4>
                    <p>Tambahkan prospek baru dari menu CRM.</p>
                </div>
            @endif
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
(function () {
    var tren = @json($tren);
    var okupansi = @json($okupansi);

    var gridColor = 'rgba(39,58,87,.08)';
    var tickColor = '#647184';

    var ctxTren = document.getElementById('chartTren');
    if (ctxTren) {
        new Chart(ctxTren, {
            type: 'line',
            data: {
                labels: tren.map(function (t) { return t.label; }),
                datasets: [
                    {
                        label: 'Booking',
                        data: tren.map(function (t) { return t.booking; }),
                        borderColor: '#5b68e8',
                        backgroundColor: 'rgba(91,104,232,.14)',
                        fill: true,
                        tension: .38,
                        borderWidth: 2.5,
                        pointRadius: 3,
                        pointBackgroundColor: '#5b68e8'
                    },
                    {
                        label: 'Nilai (juta)',
                        data: tren.map(function (t) { return Math.round(t.nilai / 100000) / 10; }),
                        borderColor: '#29b98c',
                        backgroundColor: 'rgba(41,185,140,.1)',
                        fill: true,
                        tension: .38,
                        borderWidth: 2,
                        pointRadius: 2,
                        yAxisID: 'y1'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                plugins: {
                    legend: { labels: { color: tickColor, boxWidth: 10, font: { size: 10, weight: '700' } } }
                },
                scales: {
                    x: { grid: { color: gridColor }, ticks: { color: tickColor, font: { size: 9 } } },
                    y: { beginAtZero: true, grid: { color: gridColor }, ticks: { color: tickColor, font: { size: 9 }, precision: 0 } },
                    y1: {
                        beginAtZero: true,
                        position: 'right',
                        grid: { display: false },
                        ticks: { color: tickColor, font: { size: 9 } }
                    }
                }
            }
        });
    }

    var ctxOk = document.getElementById('chartOkupansi');
    if (ctxOk) {
        new Chart(ctxOk, {
            type: 'bar',
            data: {
                labels: okupansi.map(function (o) { return o.label; }),
                datasets: [{
                    label: 'Okupansi %',
                    data: okupansi.map(function (o) { return o.persen; }),
                    backgroundColor: okupansi.map(function (o) {
                        return o.persen >= 70 ? 'rgba(255,104,77,.85)'
                            : o.persen >= 40 ? 'rgba(215,255,85,.95)'
                            : 'rgba(91,104,232,.55)';
                    }),
                    borderRadius: 8,
                    borderSkipped: false
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        callbacks: {
                            label: function (c) {
                                var row = okupansi[c.dataIndex];
                                return row.terisi + ' / ' + row.total + ' slot (' + row.persen + '%)';
                            }
                        }
                    }
                },
                scales: {
                    x: { grid: { display: false }, ticks: { color: tickColor, font: { size: 9 } } },
                    y: {
                        beginAtZero: true,
                        max: 100,
                        grid: { color: gridColor },
                        ticks: { color: tickColor, font: { size: 9 }, callback: function (v) { return v + '%'; } }
                    }
                }
            }
        });
    }
})();
</script>
@endpush
