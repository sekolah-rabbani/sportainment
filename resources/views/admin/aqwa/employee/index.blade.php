@extends('admin.aqwa.layouts.app')

@section('title', 'Karyawan & KPK')
@section('crumb', 'Pelanggan')
@section('heading', 'Karyawan & KPK')

@section('content')

{{-- Pesan sukses/error sudah ditampilkan oleh layout admin AQWA.
     Jangan diulang di sini supaya tidak muncul dua kali. --}}

{{-- RELASI MENUNGGU PERSETUJUAN --}}
<div class="adm-card" style="margin-bottom:16px">
  <div class="adm-card-head">
    <h3>Relasi menunggu persetujuan</h3>
    <span class="aq-badge {{ $pendingLinks->count() ? 'aq-badge-warn' : 'aq-badge-muted' }}">
      {{ $pendingLinks->count() }} menunggu
    </span>
  </div>

  <p style="font-size:12px;line-height:1.6;color:var(--muted);margin:0 0 14px">
    Member mendeklarasikan hubungannya sendiri saat checkout. Admin memverifikasi
    sebelum pembayaran KPK boleh diverifikasi.
    Untuk hubungan <em>diri sendiri</em>, nama akun dibandingkan otomatis dengan
    nama karyawan di data HR sebagai alat bantu — bukan keputusan otomatis.
  </p>

  @if ($pendingLinks->count())
    <div style="display:flex;flex-direction:column;gap:12px">
      @foreach ($pendingLinks as $link)
        <div style="border:1px solid var(--line);border-radius:12px;background:#fff;padding:14px">
          <div style="display:flex;align-items:flex-start;gap:12px;flex-wrap:wrap;margin-bottom:12px">
            <div style="flex:1 1 220px;min-width:0">
              <strong style="display:block;font-size:13.5px">{{ $link->user?->name ?? '—' }}</strong>
              <small style="color:var(--muted);font-size:11.5px">
                {{ $link->user?->email }} &middot; {{ $link->user?->phone }}
              </small>
            </div>

            <div style="flex:1 1 200px;min-width:0">
              <small style="display:block;font-size:10.5px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted)">NIK</small>
              <code style="font-size:12px">{{ $link->nik }}</code>
              <div style="font-size:11.5px;color:var(--muted)">{{ $link->employee_name ?? '—' }}</div>
            </div>

            <div style="flex:1 1 180px;min-width:0">
              <small style="display:block;font-size:10.5px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted)">Deklarasi</small>
              <strong style="display:block;font-size:12.5px">{{ $link->relationLabel() }}</strong>
            </div>

            {{-- "Cocok nama" hanya bermakna untuk hubungan "diri sendiri".
                 Untuk keluarga, nama pasti berbeda dari nama karyawan, jadi
                 badge-nya tidak ditampilkan sama sekali. --}}
            @if ($link->claimsSelf())
              <div style="flex:0 0 auto">
                <small style="display:block;font-size:10.5px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted)">Cocok nama</small>
                <span class="aq-badge {{ $link->name_match === 'exact' ? 'aq-badge-ok' : ($link->name_match === 'similar' ? 'aq-badge-warn' : 'aq-badge-danger') }}">
                  {{ $link->nameMatchLabel() }}
                </span>
              </div>
            @endif
          </div>

          @if ($link->claimsSelf() && $link->name_match === 'different')
            <div class="adm-alert adm-alert-warning" style="margin-bottom:12px">
              <i class="fa-solid fa-triangle-exclamation"></i>
              <span>
                Mengaku sebagai karyawan, tapi nama akun berbeda dari nama di HR.
                Periksa dulu sebelum menyetujui.
              </span>
            </div>
          @endif

          <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px" class="aq-detail-grid">
            <form method="POST" action="{{ route('admin.aqwa.employee.link.approve', $link->id) }}">
              @csrf
              <input type="text" name="note" placeholder="Catatan (opsional)"
                     style="width:100%;padding:9px 11px;border:1px solid var(--line-strong);border-radius:9px;background:#fff;font-size:12.5px;margin-bottom:8px">
              <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm" style="width:100%;justify-content:center">
                <i class="fa-solid fa-check"></i> Setujui
              </button>
            </form>

            <form method="POST" action="{{ route('admin.aqwa.employee.link.reject', $link->id) }}"
                  data-confirm="Tolak relasi ini? Member tidak bisa memakai KPK sampai diubah lagi.">
              @csrf
              <input type="text" name="note" required placeholder="Alasan penolakan (wajib)"
                     style="width:100%;padding:9px 11px;border:1px solid var(--line-strong);border-radius:9px;background:#fff;font-size:12.5px;margin-bottom:8px">
              <button type="submit" class="adm-btn adm-btn-ghost adm-btn-sm" style="width:100%;justify-content:center;color:var(--danger)">
                <i class="fa-solid fa-xmark"></i> Tolak
              </button>
            </form>
          </div>

          {{-- PERBAIKI LANGSUNG: admin bisa ubah NIK, hubungan, dan status
               tanpa membuat member checkout ulang. --}}
          <details style="margin-top:10px">
            <summary style="cursor:pointer;font-size:12px;font-weight:800;color:var(--muted);letter-spacing:.04em">
              Perbaiki relasi (ubah NIK / hubungan / status)
            </summary>

            <form method="POST" action="{{ route('admin.aqwa.employee.link.update', $link->id) }}"
                  style="margin-top:10px;padding:12px;border:1px solid var(--line);border-radius:10px;background:#f7f7fa">
              @csrf
              @method('PUT')

              <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:10px" class="aq-detail-grid">
                <div>
                  <label style="display:block;font-size:10.5px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:4px">NIK</label>
                  <input type="text" name="nik" value="{{ $link->nik }}" required
                         style="width:100%;padding:9px 11px;border:1px solid var(--line-strong);border-radius:9px;background:#fff;font-size:12.5px">
                </div>
                <div>
                  <label style="display:block;font-size:10.5px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:4px">Hubungan</label>
                  <select name="relation" required
                          style="width:100%;padding:9px 11px;border:1px solid var(--line-strong);border-radius:9px;background:#fff;font-size:12.5px">
                    @foreach (\App\Models\Aqwa\AqwaEmployeeLink::relationLabels() as $value => $label)
                      <option value="{{ $value }}" @selected($link->relation === $value)>{{ $label }}</option>
                    @endforeach
                  </select>
                </div>
              </div>

              <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:10px" class="aq-detail-grid">
                <div>
                  <label style="display:block;font-size:10.5px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:4px">Status</label>
                  <select name="status" required
                          style="width:100%;padding:9px 11px;border:1px solid var(--line-strong);border-radius:9px;background:#fff;font-size:12.5px">
                    <option value="pending" @selected($link->isPending())>Menunggu verifikasi</option>
                    <option value="approved" @selected($link->isApproved())>Disetujui</option>
                    <option value="rejected" @selected($link->isRejected())>Ditolak</option>
                  </select>
                </div>
                <div>
                  <label style="display:block;font-size:10.5px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:4px">Catatan</label>
                  <input type="text" name="note" value="{{ $link->review_note }}" placeholder="Catatan admin (opsional)"
                         style="width:100%;padding:9px 11px;border:1px solid var(--line-strong);border-radius:9px;background:#fff;font-size:12.5px">
                </div>
              </div>

              <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm" style="width:100%;justify-content:center">
                <i class="fa-solid fa-floppy-disk"></i> Simpan perbaikan
              </button>

              <p style="margin:8px 0 0;font-size:11px;line-height:1.5;color:var(--muted)">
                Member tidak perlu checkout ulang. Pesanan KPK yang menunggu
                akan otomatis bisa diverifikasi setelah status disetujui.
              </p>
            </form>
          </details>
        </div>
      @endforeach
    </div>
  @else
    <div class="aq-empty" style="padding:24px">
      <i class="fa-solid fa-circle-check"></i>
      <h4>Tidak ada relasi menunggu</h4>
      <p>Semua deklarasi hubungan sudah ditinjau.</p>
    </div>
  @endif
</div>

<div class="adm-card" style="margin-bottom:16px">
  <div class="adm-card-head">
    <h3>Relasi NIK karyawan dengan akun AQWA</h3>
    <a href="{{ route('admin.aqwa.employee.recap', ['periode' => $period]) }}" class="adm-btn adm-btn-primary adm-btn-sm">
      <i class="fa-solid fa-file-invoice-dollar"></i> Rekap {{ $period }}
    </a>
  </div>

  <p style="font-size:12px;line-height:1.6;color:var(--muted);margin:0 0 14px">
    Karyawan Yayasan Rabbani bisa membayar membership 1 Bulan dengan
    <strong>KPK (Kredit Pembelanjaan Karyawan)</strong>. Satu NIK boleh dipakai
    maksimal <strong>2 akun AQWA</strong> (karyawan + 1 keluarga).
    Data karyawan dibaca langsung dari database HR, jadi status kontrak selalu terbaru.
  </p>

  <form method="GET" action="{{ route('admin.aqwa.employee.index') }}" style="display:flex;gap:8px;margin-bottom:16px">
    <input type="text" name="q" value="{{ $keyword }}" placeholder="Cari NIK, nama karyawan, atau nama/email member"
           style="flex:1 1 auto;padding:10px 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
    <button type="submit" class="adm-btn adm-btn-ghost adm-btn-sm">Cari</button>
    @if ($keyword !== '')
      <a href="{{ route('admin.aqwa.employee.index') }}" class="adm-btn adm-btn-ghost adm-btn-sm">Reset</a>
    @endif
  </form>

  @if ($grouped->count())
    <div style="display:flex;flex-direction:column;gap:12px">
      @foreach ($grouped as $group)
        <div style="border:1px solid var(--line);border-radius:12px;background:#fff;overflow:hidden">
          <div style="display:flex;align-items:center;gap:12px;padding:12px 14px;background:#f7f7fa;border-bottom:1px solid var(--line);flex-wrap:wrap">
            <div style="flex:1 1 auto;min-width:0">
              <strong style="display:block;font-size:13.5px">{{ $group['nama'] }}</strong>
              <small style="color:var(--muted);font-size:11.5px">
                NIK <code>{{ $group['nik'] }}</code>
                @if ($group['email']) &middot; {{ $group['email'] }} @endif
              </small>
            </div>

            @if ($group['kontrak'] === 1)
              <span class="aq-badge aq-badge-ok">Karyawan aktif</span>
            @elseif ($group['kontrak'] === 0)
              <span class="aq-badge aq-badge-danger">Tidak aktif</span>
            @else
              <span class="aq-badge aq-badge-muted">Tidak ditemukan di HR</span>
            @endif

            <span class="aq-badge {{ $group['accounts']->count() >= 2 ? 'aq-badge-warn' : 'aq-badge-muted' }}">
              {{ $group['accounts']->count() }}/2 akun
            </span>
          </div>

          <div class="aq-table-wrap">
            <table class="aq-table">
              <thead>
                <tr>
                  <th>Akun AQWA</th>
                  <th>Hubungan</th>
                  <th>Status</th>
                  <th>Kode member</th>
                  <th>Membership terakhir</th>
                  <th></th>
                </tr>
              </thead>
              <tbody>
                @foreach ($group['accounts'] as $link)
                  <tr>
                    <td>
                      <strong>{{ $link->user?->name ?? '—' }}</strong>
                      <div style="font-size:11px;color:var(--muted)">{{ $link->user?->email }}</div>
                    </td>
                    <td>
                      <span class="aq-badge {{ $link->claimsSelf() ? 'aq-badge-ok' : 'aq-badge-muted' }}">
                        {{ $link->relationLabel() }}
                      </span>
                    </td>
                    <td>
                      <span class="aq-badge {{ $link->isApproved() ? 'aq-badge-ok' : ($link->isRejected() ? 'aq-badge-danger' : 'aq-badge-warn') }}">
                        {{ $link->statusLabel() }}
                      </span>
                      @if ($link->review_note)
                        <div style="font-size:11px;color:var(--muted)">{{ $link->review_note }}</div>
                      @endif
                    </td>
                    <td>
                      @if ($link->user?->member_code)
                        <code style="font-size:11px">{{ $link->user->member_code }}</code>
                      @else
                        <span style="color:var(--muted)">—</span>
                      @endif
                    </td>
                    <td class="num">
                      @php $ms = $membershipByUser[$link->user_id] ?? null; @endphp
                      @if ($ms)
                        <div style="font-size:11.5px;line-height:1.5">
                          {{ $ms->ends_at->translatedFormat('d M Y') }}
                          <span class="aq-badge {{ $ms->status_badge }}" style="font-size:9.5px">
                            {{ $ms->status_label }}
                          </span>
                        </div>
                        <div style="font-size:10.5px;color:var(--muted)">
                          {{ $ms->plan?->name ?? '—' }}
                          @if ($ms->source === 'admin') &middot; dibuat admin @endif
                        </div>
                      @else
                        <span style="color:var(--muted)">Belum ada</span>
                      @endif
                    </td>
                    <td>
                      <div style="display:flex;gap:6px;align-items:flex-start">
                        @if ($ms)
                          <a href="{{ route('admin.aqwa.membership.show', $ms->id) }}"
                             class="adm-btn adm-btn-primary adm-btn-sm" title="Perpanjang membership">
                            <i class="fa-solid fa-rotate"></i>
                          </a>
                        @endif
                        <details id="relasi-{{ $link->id }}">
                        <summary class="adm-btn adm-btn-ghost adm-btn-sm" style="cursor:pointer;list-style:none">
                          <i class="fa-solid fa-pen"></i>
                        </summary>
                        <form method="POST" action="{{ route('admin.aqwa.employee.link.update', $link->id) }}"
                              style="margin-top:8px;padding:10px;border:1px solid var(--line);border-radius:10px;background:#f7f7fa;min-width:260px">
                          @csrf
                          @method('PUT')

                          <div style="margin-bottom:8px">
                            <label style="display:block;font-size:10px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:3px">NIK</label>
                            <input type="text" name="nik" value="{{ $link->nik }}" required
                                   style="width:100%;padding:7px 9px;border:1px solid var(--line-strong);border-radius:8px;background:#fff;font-size:12px">
                          </div>

                          <div style="margin-bottom:8px">
                            <label style="display:block;font-size:10px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:3px">Hubungan</label>
                            <select name="relation" required
                                    style="width:100%;padding:7px 9px;border:1px solid var(--line-strong);border-radius:8px;background:#fff;font-size:12px">
                              @foreach (\App\Models\Aqwa\AqwaEmployeeLink::relationLabels() as $value => $label)
                                <option value="{{ $value }}" @selected($link->relation === $value)>{{ $label }}</option>
                              @endforeach
                            </select>
                          </div>

                          <div style="margin-bottom:8px">
                            <label style="display:block;font-size:10px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:3px">Status</label>
                            <select name="status" required
                                    style="width:100%;padding:7px 9px;border:1px solid var(--line-strong);border-radius:8px;background:#fff;font-size:12px">
                              <option value="pending" @selected($link->isPending())>Menunggu verifikasi</option>
                              <option value="approved" @selected($link->isApproved())>Disetujui</option>
                              <option value="rejected" @selected($link->isRejected())>Ditolak</option>
                            </select>
                          </div>

                          <div style="margin-bottom:8px">
                            <label style="display:block;font-size:10px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:3px">Catatan</label>
                            <input type="text" name="note" value="{{ $link->review_note }}"
                                   style="width:100%;padding:7px 9px;border:1px solid var(--line-strong);border-radius:8px;background:#fff;font-size:12px">
                          </div>

                          <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm" style="width:100%;justify-content:center">
                            <i class="fa-solid fa-floppy-disk"></i> Simpan
                          </button>
                        </form>
                        </details>
                      </div>
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        </div>
      @endforeach
    </div>

    <div style="margin-top:14px">{{ $links->links() }}</div>
  @else
    <div class="aq-empty" style="padding:28px">
      <i class="fa-solid fa-id-card"></i>
      <h4>Belum ada akun terhubung ke NIK</h4>
      <p>Relasi muncul otomatis saat member checkout memakai NIK karyawan.</p>
    </div>
  @endif
</div>

{{-- PESANAN KPK MENUNGGU VERIFIKASI --}}
<div class="adm-card">
  <div class="adm-card-head">
    <h3>Pesanan KPK menunggu verifikasi</h3>
    <small>{{ $pending->count() }} pesanan</small>
  </div>
  @if ($pending->count())
    <div class="aq-table-wrap">
      <table class="aq-table">
        <thead>
          <tr>
            <th>Referensi</th>
            <th>Pendaftar</th>
            <th>NIK</th>
            <th>Paket</th>
            <th>Nilai</th>
            <th>Dibuat</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($pending as $order)
            <tr>
              <td><code style="font-size:11px">{{ $order->reference }}</code></td>
              <td>
                <strong>{{ $order->user?->name ?? '—' }}</strong>
                <div style="font-size:11px;color:var(--muted)">{{ $order->user?->phone }}</div>
              </td>
              <td>
                <code style="font-size:11px">{{ $order->employee_nik }}</code>
                <div style="font-size:11px;color:var(--muted)">{{ $order->employee_name }}</div>
              </td>
              <td>{{ $order->plan?->name ?? '—' }}</td>
              <td class="num">Rp {{ number_format($order->total, 0, ',', '.') }}</td>
              <td class="num">{{ $order->created_at?->translatedFormat('d M Y') }}</td>
              <td>
                <a href="{{ route('admin.aqwa.order.show', $order->id) }}" class="adm-btn adm-btn-ghost adm-btn-sm">
                  Detail
                </a>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @else
    <div class="aq-empty" style="padding:24px">
      <i class="fa-solid fa-circle-check"></i>
      <h4>Tidak ada pesanan KPK tertunda</h4>
      <p>Semua pesanan KPK sudah diverifikasi.</p>
    </div>
  @endif
</div>

{{-- PESANAN KPK BERMASALAH: relasi ditolak / tidak ditemukan --}}
@if ($blocked->count())
  <div class="adm-card" style="margin-top:16px">
    <div class="adm-card-head">
      <h3>Pesanan KPK bermasalah</h3>
      <span class="aq-badge aq-badge-danger">{{ $blocked->count() }} perlu tindakan</span>
    </div>

    <p style="font-size:12px;line-height:1.6;color:var(--muted);margin:0 0 14px">
      Pesanan ini <strong>tidak bisa diverifikasi</strong> karena relasi NIK-nya
      ditolak atau tidak ditemukan. Tolak pesanannya supaya member tahu dan bisa
      checkout ulang dengan NIK yang benar.
    </p>

    <div class="aq-table-wrap">
      <table class="aq-table">
        <thead>
          <tr>
            <th>Referensi</th>
            <th>Pendaftar</th>
            <th>NIK</th>
            <th>Status relasi</th>
            <th>Nilai</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($blocked as $order)
            @php
              $badLink = \App\Models\Aqwa\AqwaEmployeeLink::where('user_id', $order->user_id)
                  ->where('nik', $order->employee_nik)
                  ->first();
            @endphp
            <tr>
              <td><code style="font-size:11px">{{ $order->reference }}</code></td>
              <td>
                <strong>{{ $order->user?->name ?? '—' }}</strong>
                <div style="font-size:11px;color:var(--muted)">{{ $order->user?->phone }}</div>
              </td>
              <td><code style="font-size:11px">{{ $order->employee_nik }}</code></td>
              <td>
                @if ($badLink)
                  <span class="aq-badge aq-badge-danger">{{ $badLink->statusLabel() }}</span>
                  @if ($badLink->review_note)
                    <div style="font-size:11px;color:var(--muted)">{{ $badLink->review_note }}</div>
                  @endif
                @else
                  <span class="aq-badge aq-badge-muted">Tidak ditemukan</span>
                @endif
              </td>
              <td class="num">Rp {{ number_format($order->total, 0, ',', '.') }}</td>
              <td>
                <a href="{{ route('admin.aqwa.order.show', $order->id) }}" class="adm-btn adm-btn-ghost adm-btn-sm">
                  Detail
                </a>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
@endif

@endsection
