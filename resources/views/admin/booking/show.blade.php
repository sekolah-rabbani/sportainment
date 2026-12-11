@extends('admin.layouts.app')

@section('title', 'Detail Booking')
@section('crumb', 'Booking')
@section('heading', $order->id)

@section('content')

<div class="adm-page-head">
    <div>
        <h2>{{ $order->nama_penyewa }}</h2>
        <p>
            {{ $order->no_hp ?: 'Tanpa nomor HP' }}
            @if ($order->asal_instansi) • {{ $order->asal_instansi }} @endif
            • dibuat {{ $order->created_at ? $order->created_at->format('d M Y H:i') : '—' }}
        </p>
    </div>
    <div class="adm-page-actions">
        <a class="adm-btn adm-btn-ghost" href="{{ route('admin.booking.index') }}">
            <i class="fa-solid fa-arrow-left"></i> Kembali
        </a>
    </div>
</div>

<div class="adm-grid adm-grid-side">
    <div>
        <div class="adm-card">
            <div class="adm-card-head">
                <h3>Slot Dipesan</h3>
                <small>{{ $order->orderDetail->count() }} sesi</small>
            </div>

            <div class="adm-table-wrap">
                <table class="adm-table">
                    <thead>
                        <tr>
                            <th>Lapangan</th>
                            <th>Tanggal</th>
                            <th>Jam</th>
                            <th>Harga</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($order->orderDetail as $detail)
                            <tr>
                                <td class="strong">{{ $detail->lapangan->nama ?? '—' }}</td>
                                <td>{{ $detail->tgl_mulai ? \Carbon\Carbon::parse($detail->tgl_mulai)->format('d M Y') : '—' }}</td>
                                <td>
                                    {{ substr((string) $detail->jam_mulai, 0, 5) }}–{{ substr((string) $detail->jam_selesai, 0, 5) }}
                                </td>
                                <td class="num">Rp {{ number_format((int) $detail->total_harga_sewa, 0, ',', '.') }}</td>
                                <td>
                                    @if ((int) $detail->status_approval === 2)
                                        <span class="adm-badge adm-badge-ok">Terkunci</span>
                                    @elseif ((int) $detail->status_approval === 3)
                                        <span class="adm-badge adm-badge-danger">Dilepas</span>
                                    @else
                                        <span class="adm-badge adm-badge-warn">Pending</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>

        <div class="adm-card">
            <div class="adm-card-head"><h3>Catatan Admin</h3></div>

            <form method="POST" action="{{ route('admin.booking.catatan', $order->id) }}">
                @csrf @method('PUT')
                <div class="adm-field">
                    <label for="catatan_admin">Catatan internal</label>
                    <textarea id="catatan_admin" name="catatan_admin" placeholder="Contoh: sudah konfirmasi via WhatsApp, menunggu bukti transfer.">{{ $order->catatan_admin }}</textarea>
                </div>
                <div class="adm-form-actions">
                    <button class="adm-btn" type="submit"><i class="fa-solid fa-floppy-disk"></i> Simpan Catatan</button>
                </div>
            </form>
        </div>
    </div>

    <div>
        <div class="adm-card">
            <div class="adm-card-head"><h3>Status</h3></div>

            <div style="display:flex;flex-direction:column;gap:10px">
                <div style="display:flex;justify-content:space-between;align-items:center">
                    <span style="font-size:11px;color:var(--muted)">Approval</span>
                    @if ((int) $order->status_approval === 1)
                        <span class="adm-badge adm-badge-warn">Menunggu</span>
                    @elseif ((int) $order->status_approval === 2)
                        <span class="adm-badge adm-badge-ok">Disetujui</span>
                    @else
                        <span class="adm-badge adm-badge-danger">Ditolak</span>
                    @endif
                </div>
                <div style="display:flex;justify-content:space-between;align-items:center">
                    <span style="font-size:11px;color:var(--muted)">Pembayaran</span>
                    <span class="adm-badge adm-badge-info">{{ $order->labelBayar() }}</span>
                </div>
                <div style="display:flex;justify-content:space-between;align-items:center">
                    <span style="font-size:11px;color:var(--muted)">Sumber</span>
                    <span class="adm-badge adm-badge-muted">{{ ucfirst($order->sumber ?? 'online') }}</span>
                </div>
            </div>

            <div style="margin-top:16px;padding-top:14px;border-top:1px solid var(--line)">
                <div style="display:flex;justify-content:space-between;font-size:12px;padding:5px 0">
                    <span>Total harga</span>
                    <b>Rp {{ number_format((int) $order->total_harga, 0, ',', '.') }}</b>
                </div>
                <div style="display:flex;justify-content:space-between;font-size:12px;padding:5px 0">
                    <span>Diskon</span>
                    <b>Rp {{ number_format((int) $order->diskon, 0, ',', '.') }}</b>
                </div>
                <div style="display:flex;justify-content:space-between;font-size:12px;padding:5px 0">
                    <span>DP diterima</span>
                    <b>Rp {{ number_format((int) $order->dp, 0, ',', '.') }}</b>
                </div>
                <div style="display:flex;justify-content:space-between;font-size:14px;padding:10px 0 0;border-top:1px solid var(--line);margin-top:6px">
                    <span style="font-weight:800">Sisa bayar</span>
                    <b style="color:var(--violet)">Rp {{ number_format(max(0, $order->totalBayar() - (int) $order->dp), 0, ',', '.') }}</b>
                </div>
            </div>
        </div>

        @if ((int) $order->status_approval === 1)
            <div class="adm-card">
                <div class="adm-card-head"><h3>Keputusan</h3></div>

                <form method="POST" action="{{ route('admin.booking.approve', $order->id) }}" style="margin-bottom:10px">
                    @csrf @method('PUT')
                    <button class="adm-btn adm-btn-lime" style="width:100%" type="submit">
                        <i class="fa-solid fa-check"></i> Setujui &amp; Kunci Slot
                    </button>
                </form>

                <form method="POST" action="{{ route('admin.booking.reject', $order->id) }}">
                    @csrf @method('PUT')
                    <div class="adm-field">
                        <label for="alasan">Alasan penolakan</label>
                        <textarea id="alasan" name="alasan" placeholder="Contoh: bukti transfer tidak valid."></textarea>
                    </div>
                    <button class="adm-btn adm-btn-danger" style="width:100%;margin-top:10px" type="submit">
                        <i class="fa-solid fa-xmark"></i> Tolak Booking
                    </button>
                </form>
            </div>
        @endif

        <div class="adm-card">
            <div class="adm-card-head"><h3>Verifikasi Pembayaran</h3></div>

            <form method="POST" action="{{ route('admin.booking.bayar', $order->id) }}">
                @csrf @method('PUT')

                <div class="adm-field">
                    <label for="status_bayar">Status pembayaran</label>
                    <select id="status_bayar" name="status_bayar">
                        <option value="0" @selected((int) $order->status_bayar === 0)>Belum bayar</option>
                        <option value="1" @selected((int) $order->status_bayar === 1)>DP diterima</option>
                        <option value="2" @selected((int) $order->status_bayar === 2)>Lunas</option>
                    </select>
                </div>

                <div class="adm-field" style="margin-top:12px">
                    <label for="dp">Nominal DP diterima</label>
                    <input type="number" id="dp" name="dp" min="0" value="{{ (int) $order->dp }}">
                    <span class="help">Kosongkan untuk memakai nilai saat ini.</span>
                </div>

                <div class="adm-form-actions">
                    <button class="adm-btn" type="submit"><i class="fa-solid fa-money-check-dollar"></i> Simpan</button>
                </div>
            </form>
        </div>

        <div class="adm-card">
            <div class="adm-card-head"><h3>Zona Berbahaya</h3></div>
            <p style="font-size:11px;color:var(--muted);margin-bottom:12px">
                Menghapus booking akan melepas slot dan menghapus riwayat detail secara permanen.
            </p>
            <form method="POST" action="{{ route('admin.booking.destroy', $order->id) }}"
                  data-confirm="Hapus booking {{ $order->id }} secara permanen?">
                @csrf @method('DELETE')
                <button class="adm-btn adm-btn-danger" style="width:100%" type="submit">
                    <i class="fa-solid fa-trash"></i> Hapus Booking
                </button>
            </form>
        </div>
    </div>
</div>

@endsection
