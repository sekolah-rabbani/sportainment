@extends('admin.layouts.app')

@section('title', 'Jadwal & Blokir')
@section('crumb', 'Operasional')
@section('heading', 'Jadwal & Blokir')

@section('content')

<div class="adm-page-head">
    <div>
        <h2>Ketersediaan <em>Slot</em></h2>
        <p>Blokir slot untuk maintenance, acara internal, atau kerja sama sekolah. Slot terblokir otomatis hilang dari kalender publik.</p>
    </div>
    <div class="adm-page-actions">
        <button class="adm-btn adm-btn-lime" type="button" data-modal-open="modalBlok">
            <i class="fa-solid fa-plus"></i> Tambah Blokir
        </button>
    </div>
</div>

<div class="adm-stats">
    <div class="adm-stat">
        <div class="label">Total Slot</div>
        <div class="value">{{ number_format($ringkasan['total']) }}</div>
        <div class="hint">7 hari ke depan</div>
    </div>
    <div class="adm-stat accent-lime">
        <div class="label">Tersedia</div>
        <div class="value">{{ number_format($ringkasan['counts']['available']) }}</div>
        <div class="hint">Bisa dipesan pengunjung</div>
    </div>
    <div class="adm-stat">
        <div class="label">Terisi</div>
        <div class="value">{{ number_format($ringkasan['counts']['booked'] + $ringkasan['counts']['pending']) }}</div>
        <div class="hint">{{ $ringkasan['counts']['pending'] }} menunggu konfirmasi</div>
    </div>
    <div class="adm-stat">
        <div class="label">Diblokir</div>
        <div class="value">
            {{ number_format($ringkasan['counts']['maintenance'] + $ringkasan['counts']['internal'] + $ringkasan['counts']['sekolah'] + $ringkasan['counts']['event'] + $ringkasan['counts']['hold']) }}
        </div>
        <div class="hint">Maintenance / internal / sekolah</div>
    </div>
</div>

<div class="adm-card">
    <form class="adm-filters" method="GET" action="{{ route('admin.jadwal.index') }}">
        <div class="adm-field">
            <label for="start">Mulai minggu</label>
            <input type="date" id="start" name="start" value="{{ $start->toDateString() }}">
        </div>
        <div class="adm-field">
            <label for="lapangan">Lapangan</label>
            <select id="lapangan" name="lapangan">
                <option value="">Semua lapangan</option>
                @foreach ($lapangan as $lap)
                    <option value="{{ $lap->id }}" @selected($lapanganId === (int) $lap->id)>{{ $lap->nama }}</option>
                @endforeach
            </select>
        </div>
        <button class="adm-btn" type="submit"><i class="fa-solid fa-filter"></i> Tampilkan</button>
        <a class="adm-btn adm-btn-ghost" href="{{ route('admin.jadwal.index') }}">Minggu ini</a>
    </form>

    <div class="adm-table-wrap" style="max-height:560px">
        <table class="adm-table" style="min-width:900px">
            <thead>
                <tr>
                    <th>Jam</th>
                    @foreach ($kalender['days'] as $day)
                        <th style="{{ $day['is_today'] ? 'background:linear-gradient(135deg,#d7ff55,#eaff9b);color:#17263b' : '' }}">
                            {{ $day['label'] }} {{ $day['day'] }} {{ $day['month'] }}
                        </th>
                    @endforeach
                </tr>
            </thead>
            <tbody>
                @php
                    $jamList = [];
                    foreach ($kalender['days'] as $day) {
                        foreach ($day['slots'] as $slot) {
                            $jamList[$slot['jam_mulai']] = true;
                        }
                    }
                    $jamList = array_keys($jamList);
                    sort($jamList);
                @endphp

                @foreach ($jamList as $jam)
                    <tr>
                        <td class="strong" style="white-space:nowrap">{{ $jam }}</td>
                        @foreach ($kalender['days'] as $day)
                            @php
                                $slotHari = collect($day['slots'])->where('jam_mulai', $jam);
                                $total = $slotHari->count();
                                $tersedia = $slotHari->where('status', 'available')->count();
                                $terisi = $slotHari->whereIn('status', ['booked', 'pending'])->count();
                                $lewat = $slotHari->where('status', 'past')->count();
                                $blokir = $total - $tersedia - $terisi - $lewat;
                            @endphp
                            <td>
                                @if ($total === 0)
                                    <span style="color:var(--muted);font-size:10px">—</span>
                                @else
                                    <div style="display:flex;gap:4px;flex-wrap:wrap">
                                        @if ($tersedia > 0)
                                            <span class="adm-badge adm-badge-ok">{{ $tersedia }} kosong</span>
                                        @endif
                                        @if ($terisi > 0)
                                            <span class="adm-badge adm-badge-info">{{ $terisi }} terisi</span>
                                        @endif
                                        @if ($blokir > 0)
                                            <span class="adm-badge adm-badge-danger">{{ $blokir }} blok</span>
                                        @endif
                                        @if ($lewat > 0)
                                            <span class="adm-badge adm-badge-muted">{{ $lewat }} lewat</span>
                                        @endif
                                    </div>
                                @endif
                            </td>
                        @endforeach
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="adm-card">
    <div class="adm-card-head">
        <h3>Daftar Blokir</h3>
        <small>{{ $blok->count() }} data pada rentang ini</small>
    </div>

    @if ($blok->count())
        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead>
                    <tr>
                        <th>Judul</th>
                        <th>Tipe</th>
                        <th>Target</th>
                        <th>Periode</th>
                        <th>Jam</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($blok as $item)
                        <tr>
                            <td class="strong">
                                {{ $item->judul }}
                                @if ($item->keterangan)
                                    <div style="font-size:10px;color:var(--muted);font-weight:400">{{ \Illuminate\Support\Str::limit($item->keterangan, 60) }}</div>
                                @endif
                            </td>
                            <td><span class="adm-badge adm-badge-violet">{{ $item->labelTipe() }}</span></td>
                            <td>{{ $item->labelTarget() }}</td>
                            <td style="white-space:nowrap">
                                {{ $item->tgl_mulai->format('d M') }} – {{ $item->tgl_selesai->format('d M Y') }}
                            </td>
                            <td>{{ $item->labelJam() }}</td>
                            <td>
                                @if ($item->status)
                                    <span class="adm-badge adm-badge-ok">Aktif</span>
                                @else
                                    <span class="adm-badge adm-badge-muted">Nonaktif</span>
                                @endif
                            </td>
                            <td>
                                <div class="actions">
                                    <button class="adm-btn adm-btn-ghost adm-btn-sm" type="button"
                                            data-modal-open="modalEdit{{ $item->id }}">
                                        <i class="fa-solid fa-pen"></i>
                                    </button>
                                    <form method="POST" action="{{ route('admin.jadwal.blok.toggle', $item->id) }}">
                                        @csrf @method('PUT')
                                        <button class="adm-btn adm-btn-ghost adm-btn-sm" type="submit" title="Aktif / nonaktif">
                                            <i class="fa-solid fa-power-off"></i>
                                        </button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.jadwal.blok.destroy', $item->id) }}"
                                          data-confirm="Hapus blokir {{ $item->judul }}?">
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
            <i class="fa-solid fa-calendar-check"></i>
            <h4>Belum ada blokir</h4>
            <p>Semua slot mengikuti jadwal normal dan booking yang masuk.</p>
        </div>
    @endif
</div>

{{-- Modal tambah --}}
<div class="adm-modal" id="modalBlok">
    <div class="adm-modal-backdrop" data-modal-close></div>
    <div class="adm-modal-panel">
        <button class="adm-modal-close" type="button" data-modal-close><i class="fa-solid fa-xmark"></i></button>
        <h3>Tambah Blokir Jadwal</h3>

        <form method="POST" action="{{ route('admin.jadwal.blok.store') }}">
            @csrf
            @include('admin.jadwal._form', ['blok' => null])
            <div class="adm-form-actions">
                <button class="adm-btn adm-btn-lime" type="submit"><i class="fa-solid fa-check"></i> Simpan Blokir</button>
                <button class="adm-btn adm-btn-ghost" type="button" data-modal-close>Batal</button>
            </div>
        </form>
    </div>
</div>

{{-- Modal edit --}}
@foreach ($blok as $item)
    <div class="adm-modal" id="modalEdit{{ $item->id }}">
        <div class="adm-modal-backdrop" data-modal-close></div>
        <div class="adm-modal-panel">
            <button class="adm-modal-close" type="button" data-modal-close><i class="fa-solid fa-xmark"></i></button>
            <h3>Edit Blokir</h3>

            <form method="POST" action="{{ route('admin.jadwal.blok.update', $item->id) }}">
                @csrf @method('PUT')
                @include('admin.jadwal._form', ['blok' => $item])
                <div class="adm-form-actions">
                    <button class="adm-btn adm-btn-lime" type="submit"><i class="fa-solid fa-check"></i> Simpan Perubahan</button>
                    <button class="adm-btn adm-btn-ghost" type="button" data-modal-close>Batal</button>
                </div>
            </form>
        </div>
    </div>
@endforeach

@endsection
