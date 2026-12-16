@extends('admin.aqwa.layouts.app')

@section('title', 'Pesanan ' . $order->reference)
@section('crumb', 'Pesanan')
@section('heading', 'Detail Pesanan')

@section('content')

<div style="display:grid;grid-template-columns:minmax(0,1.5fr) minmax(0,1fr);gap:16px;align-items:start" class="aq-detail-grid">

  <div>
    <div class="adm-card" style="margin-bottom:16px">
      <div class="adm-card-head">
        <h3>{{ $order->reference }}</h3>
        <a class="adm-btn adm-btn-ghost adm-btn-sm" href="{{ route('admin.aqwa.order.index') }}">
          <i class="fa-solid fa-arrow-left"></i> Kembali
        </a>
      </div>

      <div class="aq-member-rows" style="margin-top:0">
        <div class="aq-member-row" style="border-color:var(--line)">
          <span style="color:var(--muted)">Status</span>
          <strong>
            <span class="aq-badge {{ $order->status === 'paid' ? 'aq-badge-ok' : ($order->status === 'unpaid' ? 'aq-badge-warn' : 'aq-badge-danger') }}">
              {{ $order->status_label }}
            </span>
          </strong>
        </div>
        <div class="aq-member-row" style="border-color:var(--line)">
          <span style="color:var(--muted)">Member</span>
          <strong>
            @if ($order->user)
              <a href="{{ route('admin.aqwa.member.show', $order->user->id) }}" style="text-decoration:underline">
                {{ $order->user->name }}
              </a>
            @else
              —
            @endif
          </strong>
        </div>
        <div class="aq-member-row" style="border-color:var(--line)">
          <span style="color:var(--muted)">Paket</span>
          <strong>{{ $order->plan?->name ?? '—' }}</strong>
        </div>
        @if ($order->visit_date)
          <div class="aq-member-row" style="border-color:var(--line)">
            <span style="color:var(--muted)">Tanggal kunjungan</span>
            <strong>{{ $order->visit_date->translatedFormat('d F Y') }}</strong>
          </div>
        @endif
        @if ($order->checkin_code)
          <div class="aq-member-row" style="border-color:var(--line)">
            <span style="color:var(--muted)">Kode check-in</span>
            <strong>{{ $order->checkin_code }}</strong>
          </div>
        @endif
        <div class="aq-member-row" style="border-color:var(--line)">
          <span style="color:var(--muted)">Metode bayar</span>
          <strong>{{ $order->payment_method_label }}</strong>
        </div>
        @php
          $pm = $order->payment_method_detail;
          $isCashOrder = $order->payment_type === 'cash';
        @endphp
        @if ($pm && ! $isCashOrder)
          @if ($pm->bank_name || $pm->account_number || $pm->account_holder)
            <div class="aq-member-row" style="border-color:var(--line)">
              <span style="color:var(--muted)">Rekening tujuan</span>
              <strong style="text-align:right">
                {{ $pm->bank_name ?: $pm->name }}
                @if ($pm->account_number)
                  <br><span style="font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:14px;letter-spacing:.04em">{{ $pm->account_number }}</span>
                @endif
                @if ($pm->account_holder)
                  <br><span style="font-weight:600;font-size:12px;color:var(--muted)">a.n. {{ $pm->account_holder }}</span>
                @endif
              </strong>
            </div>
          @endif
          @if ($pm->merchant_name)
            <div class="aq-member-row" style="border-color:var(--line)">
              <span style="color:var(--muted)">Merchant QRIS</span>
              <strong>{{ $pm->merchant_name }}</strong>
            </div>
          @endif
          @if ($pm->instructions)
            <div class="aq-member-row" style="border-color:var(--line)">
              <span style="color:var(--muted)">Instruksi</span>
              <strong style="font-weight:600;font-size:12px;white-space:pre-line">{{ $pm->instructions }}</strong>
            </div>
          @endif
        @endif
        @if ($order->voucher_code)
          <div class="aq-member-row" style="border-color:var(--line)">
            <span style="color:var(--muted)">Voucher</span>
            <strong>{{ $order->voucher_code }}</strong>
          </div>
        @endif
        <div class="aq-member-row" style="border-color:var(--line)">
          <span style="color:var(--muted)">Dibuat</span>
          <strong>{{ $order->created_at?->translatedFormat('d F Y H:i') }}</strong>
        </div>
        @if ($order->claimed_paid_at)
          <div class="aq-member-row" style="border-color:var(--line)">
            <span style="color:var(--muted)">Klaim bayar</span>
            <strong>{{ $order->claimed_paid_at->translatedFormat('d F Y H:i') }}</strong>
          </div>
        @endif
        @if ($order->paid_at)
          <div class="aq-member-row" style="border-color:var(--line)">
            <span style="color:var(--muted)">Dibayar</span>
            <strong>{{ $order->paid_at->translatedFormat('d F Y') }}</strong>
          </div>
        @endif
        @if ($order->verified_by_name)
          <div class="aq-member-row" style="border-color:var(--line)">
            <span style="color:var(--muted)">Diverifikasi oleh</span>
            <strong>{{ $order->verified_by_name }}</strong>
          </div>
        @endif
        @if ($order->admin_note)
          <div class="aq-member-row" style="border-color:var(--line)">
            <span style="color:var(--muted)">Catatan admin</span>
            <strong style="font-weight:600;font-size:12px">{{ $order->admin_note }}</strong>
          </div>
        @endif
      </div>
    </div>

    {{-- RINCIAN BIAYA --}}
    <div class="adm-card" style="margin-bottom:16px">
      <div class="adm-card-head"><h3>Rincian biaya</h3></div>

      <div class="aq-member-rows" style="margin-top:0">
        <div class="aq-member-row" style="border-color:var(--line)">
          <span style="color:var(--muted)">Harga dasar</span>
          <strong>Rp {{ number_format($order->base_amount ?? $order->amount, 0, ',', '.') }}</strong>
        </div>
        @if ($order->discount > 0)
          <div class="aq-member-row" style="border-color:var(--line)">
            <span style="color:var(--muted)">Diskon</span>
            <strong style="color:var(--ok)">− Rp {{ number_format($order->discount, 0, ',', '.') }}</strong>
          </div>
        @endif
        @if ($order->unique_code)
          <div class="aq-member-row" style="border-color:var(--line)">
            <span style="color:var(--muted)">Kode unik</span>
            <strong>{{ $order->unique_code }}</strong>
          </div>
        @endif
        @if ($order->fee > 0)
          <div class="aq-member-row" style="border-color:var(--line)">
            <span style="color:var(--muted)">Biaya admin</span>
            <strong>Rp {{ number_format($order->fee, 0, ',', '.') }}</strong>
          </div>
        @endif
        <div class="aq-member-row" style="border-color:var(--line)">
          <span style="color:var(--muted);font-weight:800">Total</span>
          <strong style="font-size:16px">Rp {{ number_format($order->total, 0, ',', '.') }}</strong>
        </div>
      </div>
    </div>

    {{-- DATA KARYAWAN (KPK) --}}
    @if ($order->is_kpk)
      @php
        $kpkLink = \App\Models\Aqwa\AqwaEmployeeLink::where('user_id', $order->user_id)
            ->where('nik', $order->employee_nik)
            ->first();
      @endphp

      <div class="adm-card" style="margin-bottom:16px">
        <div class="adm-card-head">
          <h3>Data karyawan (KPK)</h3>
          <span class="aq-badge aq-badge-warn">Kredit Pembelanjaan Karyawan</span>
        </div>

        <div class="aq-member-rows" style="margin-top:0">
          <div class="aq-member-row" style="border-color:var(--line)">
            <span style="color:var(--muted)">NIK</span>
            <strong><code>{{ $order->employee_nik }}</code></strong>
          </div>
          <div class="aq-member-row" style="border-color:var(--line)">
            <span style="color:var(--muted)">Nama karyawan</span>
            <strong>{{ $order->employee_name ?? '—' }}</strong>
          </div>
          <div class="aq-member-row" style="border-color:var(--line)">
            <span style="color:var(--muted)">Email karyawan</span>
            <strong style="font-size:12px">{{ $order->employee_email ?? 'Belum terdaftar di HR' }}</strong>
          </div>
          <div class="aq-member-row" style="border-color:var(--line)">
            <span style="color:var(--muted)">Periode tagihan</span>
            <strong>{{ $order->kpk_period ?? '—' }}</strong>
          </div>
          <div class="aq-member-row" style="border-color:var(--line)">
            <span style="color:var(--muted)">Hubungan dideklarasikan</span>
            <strong>{{ $kpkLink?->relationLabel() ?? '—' }}</strong>
          </div>
          <div class="aq-member-row" style="border-color:var(--line)">
            <span style="color:var(--muted)">Status relasi</span>
            <span class="aq-badge {{ $kpkLink?->isApproved() ? 'aq-badge-ok' : ($kpkLink?->isRejected() ? 'aq-badge-danger' : 'aq-badge-warn') }}">
              {{ $kpkLink?->statusLabel() ?? 'Tidak ditemukan' }}
            </span>
          </div>
        </div>

        @if ($kpkLink && ! $kpkLink->isApproved())
          <div class="adm-alert adm-alert-warning" style="margin-top:12px">
            <i class="fa-solid fa-triangle-exclamation"></i>
            <span>
              @if ($kpkLink->isRejected())
                Relasi NIK ini <strong>ditolak</strong>, jadi pembayaran KPK tidak bisa
                diverifikasi. Tolak pesanan ini supaya member bisa checkout ulang
                dengan NIK yang benar.
              @else
                Relasi NIK ini belum disetujui, jadi pembayaran KPK belum bisa diverifikasi.
                Setujui dulu di menu Karyawan &amp; KPK.
              @endif
            </span>
          </div>
        @endif

        <p style="font-size:11.5px;line-height:1.6;color:var(--muted);margin:12px 0 0">
          Nilai pesanan ini akan disetorkan ke HCD untuk dipotong dari gaji karyawan.
          Hanya pesanan <strong>lunas</strong> yang boleh masuk rekap setoran.
        </p>

        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:10px">
          <a href="{{ route('admin.aqwa.employee.recap', ['periode' => $order->kpk_period]) }}"
             class="adm-btn adm-btn-ghost adm-btn-sm">
            <i class="fa-solid fa-file-invoice-dollar"></i> Lihat rekap {{ $order->kpk_period }}
          </a>
          <a href="{{ route('admin.aqwa.employee.index', ['q' => $order->employee_nik]) }}"
             class="adm-btn adm-btn-ghost adm-btn-sm">
            <i class="fa-solid fa-id-card"></i> Kelola relasi NIK
          </a>
        </div>
      </div>
    @endif

    {{-- MEMBERSHIP HASIL --}}
    @if ($order->memberships->count())
      <div class="adm-card" style="margin-bottom:16px">
        <div class="adm-card-head"><h3>Membership dari pesanan ini</h3></div>

        <div class="aq-table-wrap">
          <table class="aq-table">
            <thead>
              <tr>
                <th>Kode</th>
                <th>Mulai</th>
                <th>Berakhir</th>
                <th>Status</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($order->memberships as $m)
                <tr>
                  <td class="num">{{ $m->member_code }}</td>
                  <td class="num">{{ $m->starts_at->format('d M Y') }}</td>
                  <td class="num">{{ $m->ends_at->format('d M Y') }}</td>
                  <td>
                    <span class="aq-badge {{ $m->is_active ? 'aq-badge-ok' : 'aq-badge-muted' }}">
                      {{ $m->status_label }}
                    </span>
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </div>
    @endif

    {{-- DOKUMEN --}}
    @php
      $orderDocs = \App\Models\Aqwa\AqwaMemberDocument::where('order_id', $order->id)->orderBy('sequence')->get();
    @endphp

    @if ($orderDocs->count())
      <div class="adm-card">
        <div class="adm-card-head">
          <h3>Dokumen transaksi</h3>
          <small>{{ $orderDocs->count() }} lampiran</small>
        </div>

        <div style="display:flex;flex-direction:column;gap:10px">
          @foreach ($orderDocs as $doc)
            <div style="padding:12px 14px;border:1px solid var(--line);border-radius:12px;background:rgba(255,255,255,.6)">
              <div style="display:flex;align-items:center;gap:10px">
                <span style="flex:0 0 auto;width:34px;height:34px;display:grid;place-items:center;border-radius:9px;background:var(--aq-navy);color:#fff;font-size:11.5px;font-weight:800">
                  {{ $doc->document_number }}
                </span>
                <div style="flex:1 1 auto;min-width:0">
                  <strong style="display:block;font-size:13px;font-weight:800">{{ $doc->plan_name ?? 'Transaksi' }}</strong>
                  <small style="font-size:11.5px;color:var(--muted)">
                    {{ $doc->type_label }} &middot; {{ $doc->period_label }}
                  </small>
                </div>
              </div>

              <div style="margin-top:8px;display:flex;flex-wrap:wrap;gap:4px 14px;font-size:11.5px;color:var(--muted)">
                <span>ID: <strong style="color:var(--ink)">{{ $doc->member_code_label }}</strong></span>
                <span>Titimangsa: <strong style="color:var(--ink)">{{ $doc->issued_date?->translatedFormat('d F Y') ?? '—' }}</strong></span>
              </div>

              <div style="margin-top:10px;display:flex;gap:6px;flex-wrap:wrap">
                <a class="adm-btn adm-btn-primary adm-btn-sm" href="{{ route('admin.aqwa.document.download', $doc->id) }}">
                  <i class="fa-solid fa-download"></i> Unduh PDF
                </a>
                <a class="adm-btn adm-btn-ghost adm-btn-sm" href="{{ route('admin.aqwa.document.preview', $doc->id) }}" target="_blank" rel="noopener">
                  <i class="fa-solid fa-eye"></i> Pratinjau
                </a>
              </div>
            </div>
          @endforeach
        </div>
      </div>
    @endif
  </div>

  <div>
    @if ($order->status === 'unpaid')
      <div class="adm-card" style="margin-bottom:16px">
        <div class="adm-card-head"><h3>Verifikasi pembayaran</h3></div>

        @php
          $pm = $order->payment_method_detail;
          $isCashOrder = $order->payment_type === 'cash';
        @endphp
        @if ($pm && ! $isCashOrder)
          <div style="background:#f7f7fa;border:1px solid var(--line);border-radius:12px;padding:14px;margin-bottom:16px">
            <p style="font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin:0 0 10px">
              Uang masuk ke
            </p>

            <div style="display:flex;flex-direction:column;gap:8px">
              <div style="display:flex;justify-content:space-between;gap:12px;font-size:13px">
                <span style="color:var(--muted)">Metode</span>
                <strong style="text-align:right">{{ $pm->name }} <span style="font-weight:600;color:var(--muted)">({{ $pm->type_label }})</span></strong>
              </div>

              @if ($pm->bank_name)
                <div style="display:flex;justify-content:space-between;gap:12px;font-size:13px">
                  <span style="color:var(--muted)">Bank</span>
                  <strong style="text-align:right">{{ $pm->bank_name }}</strong>
                </div>
              @endif

              @if ($pm->account_number)
                <div style="display:flex;justify-content:space-between;gap:12px;font-size:13px">
                  <span style="color:var(--muted)">Nomor rekening</span>
                  <strong style="text-align:right;font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:15px;letter-spacing:.06em">{{ $pm->account_number }}</strong>
                </div>
              @endif

              @if ($pm->account_holder)
                <div style="display:flex;justify-content:space-between;gap:12px;font-size:13px">
                  <span style="color:var(--muted)">Atas nama</span>
                  <strong style="text-align:right">{{ $pm->account_holder }}</strong>
                </div>
              @endif

              @if ($pm->merchant_name)
                <div style="display:flex;justify-content:space-between;gap:12px;font-size:13px">
                  <span style="color:var(--muted)">Merchant QRIS</span>
                  <strong style="text-align:right">{{ $pm->merchant_name }}</strong>
                </div>
              @endif

              @if ($pm->instructions)
                <div style="font-size:12px;color:var(--muted);white-space:pre-line;border-top:1px solid var(--line);padding-top:8px;margin-top:2px">
                  {{ $pm->instructions }}
                </div>
              @endif
            </div>

            <p style="font-size:11px;color:var(--muted);margin:10px 0 0">
              Cocokkan nominal dan tujuan transfer dengan data di atas sebelum menekan verifikasi.
            </p>
          </div>
        @endif

        @if ($order->proof_path)
          <div style="margin-bottom:16px">
            <p style="font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin:0 0 8px">
              Bukti transfer dari member
            </p>
            <a href="{{ route('admin.aqwa.order.proof', $order->id) }}" target="_blank" rel="noopener"
               style="display:block;border:1px solid var(--line);border-radius:10px;overflow:hidden;background:#fff">
              <img src="{{ route('admin.aqwa.order.proof', $order->id) }}" alt="Bukti transfer {{ $order->reference }}"
                   style="display:block;width:100%;height:auto;max-height:320px;object-fit:contain">
            </a>
            <p style="font-size:11px;color:var(--muted);margin-top:6px">Klik gambar untuk membuka ukuran penuh.</p>
          </div>
        @endif

        {{-- RIWAYAT PEMBAYARAN (di luar form verifikasi: HTML tidak
             mengizinkan form bersarang, dan form bersarang membuat tombol
             simpan tidak berfungsi) --}}
        @if ($order->orderPayments->count())
          <div style="margin-bottom:16px">
            <p style="font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin:0 0 8px">
              Pembayaran tercatat
            </p>

            <div style="display:flex;flex-direction:column;gap:8px">
              @foreach ($order->orderPayments as $pay)
                @php $isVoid = $pay->status === 'void'; @endphp
                <div style="display:flex;align-items:center;gap:10px;padding:10px 12px;border:1px solid {{ $isVoid ? 'var(--danger)' : 'var(--line)' }};border-radius:10px;background:{{ $isVoid ? '#fff5f5' : '#fff' }};{{ $isVoid ? 'opacity:.75' : '' }}">
                  <div style="flex:1 1 auto;min-width:0">
                    <strong style="display:block;font-size:13px;{{ $isVoid ? 'text-decoration:line-through;color:var(--muted)' : '' }}">
                      {{ $pay->method_label }}
                      @if ($isVoid)
                        <span style="display:inline-block;margin-left:6px;padding:1px 6px;border-radius:6px;background:var(--danger);color:#fff;font-size:10px;font-weight:800;letter-spacing:.06em;text-decoration:none">DIBATALKAN</span>
                      @endif
                    </strong>
                    <small style="color:var(--muted);font-size:11.5px">
                      {{ $pay->paid_at?->translatedFormat('d M Y') ?? '—' }}
                      @if ($pay->received_by_name) &middot; oleh {{ $pay->received_by_name }} @endif
                      @if ($pay->note) &middot; {{ $pay->note }} @endif
                    </small>
                  </div>
                  <strong style="font-size:13px;white-space:nowrap;{{ $isVoid ? 'text-decoration:line-through;color:var(--muted)' : '' }}">Rp {{ number_format($pay->amount, 0, ',', '.') }}</strong>

                  @unless ($isVoid)
                    <form method="POST" action="{{ route('admin.aqwa.order.payment.delete', [$order->id, $pay->id]) }}"
                          data-confirm="Hapus baris pembayaran ini? Total akan dihitung ulang.">
                      @csrf
                      @method('DELETE')
                      <button type="submit" class="adm-btn adm-btn-ghost adm-btn-sm" style="color:var(--danger);padding:4px 8px">
                        <i class="fa-solid fa-trash"></i>
                      </button>
                    </form>
                  @endunless
                </div>
              @endforeach
            </div>
          </div>
        @endif

        <form method="POST" action="{{ route('admin.aqwa.order.verify', $order->id) }}" id="aqPayForm">
          @csrf

          {{-- RINGKASAN TAGIHAN --}}
          <div style="background:#f7f7fa;border:1px solid var(--line);border-radius:12px;padding:14px;margin-bottom:16px">
            <div style="display:flex;justify-content:space-between;gap:12px;font-size:13px;margin-bottom:6px">
              <span style="color:var(--muted)">Total tagihan</span>
              <strong>Rp {{ number_format($order->total, 0, ',', '.') }}</strong>
            </div>
            <div style="display:flex;justify-content:space-between;gap:12px;font-size:13px;margin-bottom:6px">
              <span style="color:var(--muted)">Sudah dibayar</span>
              <strong style="color:var(--ok)">Rp {{ number_format($order->paid_total, 0, ',', '.') }}</strong>
            </div>
            <div style="display:flex;justify-content:space-between;gap:12px;font-size:13px;padding-top:8px;border-top:1px solid var(--line)">
              <span style="color:var(--muted)">Sisa tagihan</span>
              <strong style="color:{{ $order->outstanding > 0 ? 'var(--danger)' : 'var(--ok)' }}">
                Rp {{ number_format($order->outstanding, 0, ',', '.') }}
              </strong>
            </div>
            @if ($order->overpaid > 0)
              <div style="display:flex;justify-content:space-between;gap:12px;font-size:13px;margin-top:6px">
                <span style="color:var(--muted)">Kelebihan bayar</span>
                <strong style="color:var(--warn, #b8860b)">Rp {{ number_format($order->overpaid, 0, ',', '.') }}</strong>
              </div>
            @endif
          </div>

          {{-- BARIS PEMBAYARAN BARU --}}
          <p style="font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin:0 0 8px">
            Catat pembayaran
          </p>

          <div id="aqPayRows" style="display:flex;flex-direction:column;gap:10px;margin-bottom:10px"></div>

          <button type="button" class="adm-btn adm-btn-ghost adm-btn-sm" id="aqPayAdd" style="width:100%;justify-content:center;margin-bottom:16px">
            <i class="fa-solid fa-plus"></i> Tambah metode pembayaran
          </button>

          <div style="display:flex;flex-direction:column;gap:12px">
            <label style="display:flex;align-items:flex-start;gap:10px;font-size:13px;cursor:pointer;padding:12px;border:1px solid var(--line);border-radius:10px;background:#fff">
              <input type="checkbox" name="activate_now" value="1" style="margin-top:2px">
              <span>
                <strong style="display:block">Aktifkan membership sekarang</strong>
                <small style="color:var(--muted);font-size:11.5px">
                  Centang kalau member boleh mulai latihan walau pembayaran belum penuh.
                  Kalau tidak dicentang, membership baru aktif setelah total terbayar lunas.
                </small>
              </span>
            </label>

            <div>
              <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">
                Catatan (opsional)
              </label>
              <textarea name="note" rows="2" placeholder="Mis. diterima tunai oleh resepsionis"
                        style="width:100%;padding:10px 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px;resize:vertical"></textarea>
            </div>

            <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm" style="justify-content:center">
              <i class="fa-solid fa-circle-check"></i> Simpan pembayaran
            </button>
          </div>
        </form>
      </div>

      <div class="adm-card">
        <div class="adm-card-head"><h3>Tolak pesanan</h3></div>

        <form method="POST" action="{{ route('admin.aqwa.order.reject', $order->id) }}"
              data-confirm="Tolak pesanan ini?">
          @csrf

          <div style="display:flex;flex-direction:column;gap:12px">
            <div>
              <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">
                Alasan penolakan
              </label>
              <textarea name="note" rows="3" required placeholder="Mis. bukti transfer tidak valid"
                        style="width:100%;padding:10px 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px;resize:vertical"></textarea>
            </div>

            <button type="submit" class="adm-btn adm-btn-ghost adm-btn-sm" style="justify-content:center;color:var(--danger)">
              <i class="fa-solid fa-circle-xmark"></i> Tolak
            </button>
          </div>
        </form>
      </div>
    @else
      {{-- PESANAN LUNAS: tampilkan rincian pembayaran, bukan sekadar status --}}
      <div class="adm-card" style="margin-bottom:16px">
        <div class="adm-card-head">
          <h3>Rincian pembayaran</h3>
          <span class="aq-badge {{ $order->payment_status === 'overpaid' ? 'aq-badge-warn' : 'aq-badge-ok' }}">
            {{ $order->payment_status_label }}
          </span>
        </div>

        <div class="aq-member-rows" style="margin-top:0">
          <div class="aq-member-row" style="border-color:var(--line)">
            <span style="color:var(--muted)">Total tagihan</span>
            <strong>Rp {{ number_format($order->total, 0, ',', '.') }}</strong>
          </div>
          <div class="aq-member-row" style="border-color:var(--line)">
            <span style="color:var(--muted)">Total dibayar</span>
            <strong style="color:var(--ok)">Rp {{ number_format($order->paid_total, 0, ',', '.') }}</strong>
          </div>
          @if ($order->overpaid > 0)
            <div class="aq-member-row" style="border-color:var(--line)">
              <span style="color:var(--muted)">Kelebihan bayar</span>
              <strong style="color:var(--warn, #b8860b)">Rp {{ number_format($order->overpaid, 0, ',', '.') }}</strong>
            </div>
          @endif
          @if ($order->outstanding > 0)
            <div class="aq-member-row" style="border-color:var(--line)">
              <span style="color:var(--muted)">Sisa tagihan</span>
              <strong style="color:var(--danger)">Rp {{ number_format($order->outstanding, 0, ',', '.') }}</strong>
            </div>
          @endif
        </div>

        @php
          // Hanya baris yang benar-benar dibayar. Baris void (hasil pembatalan)
          // tidak boleh ikut dihitung sebagai transaksi.
          $paidRows = $order->orderPayments->where('status', 'paid');
          $voidRows = $order->orderPayments->where('status', 'void');
        @endphp

        @if ($paidRows->count())
          <p style="font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin:16px 0 8px">
            Cara bayar ({{ $paidRows->count() }} transaksi)
          </p>

          <div style="display:flex;flex-direction:column;gap:8px">
            @foreach ($paidRows as $pay)
              <div style="display:flex;align-items:center;gap:10px;padding:10px 12px;border:1px solid var(--line);border-radius:10px;background:#fff">
                <div style="flex:1 1 auto;min-width:0">
                  <strong style="display:block;font-size:13px">{{ $pay->method_label }}</strong>
                  <small style="color:var(--muted);font-size:11.5px">
                    {{ $pay->paid_at?->translatedFormat('d M Y') ?? '—' }}
                    @if ($pay->received_by_name) &middot; oleh {{ $pay->received_by_name }} @endif
                    @if ($pay->note) &middot; {{ $pay->note }} @endif
                  </small>
                </div>
                <strong style="font-size:13px;white-space:nowrap">Rp {{ number_format($pay->amount, 0, ',', '.') }}</strong>
              </div>
            @endforeach
          </div>

          @if ($paidRows->count() > 1)
            <p style="font-size:11.5px;color:var(--muted);margin:10px 0 0">
              Pembayaran dilakukan dengan {{ $paidRows->count() }} metode/transaksi (cicilan).
            </p>
          @endif
        @else
          <p style="font-size:12px;color:var(--muted);margin:12px 0 0">
            Tidak ada rincian pembayaran tercatat untuk pesanan ini.
          </p>
        @endif

        @if ($voidRows->count())
          <p style="font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin:16px 0 8px">
            Pembayaran dibatalkan ({{ $voidRows->count() }})
          </p>

          <div style="display:flex;flex-direction:column;gap:8px">
            @foreach ($voidRows as $pay)
              <div style="display:flex;align-items:center;gap:10px;padding:10px 12px;border:1px dashed var(--line-strong);border-radius:10px;background:#fafafa;opacity:.8">
                <div style="flex:1 1 auto;min-width:0">
                  <strong style="display:block;font-size:13px;color:var(--muted);text-decoration:line-through">{{ $pay->method_label }}</strong>
                  <small style="color:var(--muted);font-size:11.5px">
                    {{ $pay->paid_at?->translatedFormat('d M Y') ?? '—' }}
                    @if ($pay->received_by_name) &middot; oleh {{ $pay->received_by_name }} @endif
                  </small>
                </div>
                <strong style="font-size:13px;white-space:nowrap;color:var(--muted);text-decoration:line-through">Rp {{ number_format($pay->amount, 0, ',', '.') }}</strong>
                <span class="aq-badge aq-badge-danger">Void</span>
              </div>
            @endforeach
          </div>

          <p style="font-size:11.5px;color:var(--muted);margin:8px 0 0">
            Baris ini tidak dihitung dalam total dibayar.
          </p>
        @endif

        @if ($order->verified_by_name || $order->verified_at)
          <p style="font-size:11.5px;color:var(--muted);margin:12px 0 0;padding-top:10px;border-top:1px solid var(--line)">
            Diverifikasi
            @if ($order->verified_by_name) oleh <strong>{{ $order->verified_by_name }}</strong> @endif
            @if ($order->verifiedBy) <span style="color:var(--muted)">({{ $order->verifiedBy->email }})</span> @endif
            @if ($order->verified_at) pada {{ $order->verified_at->translatedFormat('d F Y, H:i') }} WIB @endif
          </p>
        @endif
      </div>

      {{-- BUKTI TRANSFER (pesanan lunas) --}}
      @if ($order->proof_path)
        <div class="adm-card" style="margin-bottom:16px">
          <div class="adm-card-head">
            <h3>Bukti transfer dari member</h3>
            <a class="adm-btn adm-btn-ghost adm-btn-sm" href="{{ route('admin.aqwa.order.proof', $order->id) }}"
               target="_blank" rel="noopener">
              <i class="fa-solid fa-up-right-from-square"></i> Buka penuh
            </a>
          </div>

          <a href="{{ route('admin.aqwa.order.proof', $order->id) }}" target="_blank" rel="noopener"
             style="display:block;border:1px solid var(--line);border-radius:10px;overflow:hidden;background:#fff">
            <img src="{{ route('admin.aqwa.order.proof', $order->id) }}" alt="Bukti transfer {{ $order->reference }}"
                 style="display:block;width:100%;height:auto;max-height:420px;object-fit:contain">
          </a>

          <p style="font-size:11px;color:var(--muted);margin-top:6px">
            Diunggah member saat mengonfirmasi pembayaran. Klik gambar untuk membuka ukuran penuh.
          </p>
        </div>
      @endif

      {{-- BATALKAN PEMBAYARAN (kalau admin salah verifikasi) --}}
      @if ($order->paid_total > 0 || $order->status === 'paid')
        <div class="adm-card" style="margin-bottom:16px">
          <div class="adm-card-head">
            <h3>Batalkan pembayaran</h3>
            <span class="aq-badge aq-badge-danger">Hati-hati</span>
          </div>

          <p style="font-size:12px;color:var(--muted);margin:0 0 12px;line-height:1.6">
            Pakai kalau pembayaran ini salah diverifikasi. Pesanan akan kembali ke
            <strong>belum dibayar</strong>, membership yang terlanjur aktif dibatalkan,
            dan dokumen transaksi dihapus. Riwayat pembayaran tetap tersimpan sebagai
            <em>void</em>.
          </p>

          @if ($order->cancelled_at)
            <div class="adm-alert adm-alert-warning" style="margin-bottom:12px">
              <i class="fa-solid fa-clock-rotate-left"></i>
              <span>
                Pernah dibatalkan {{ $order->cancelled_at->translatedFormat('d F Y, H:i') }} WIB
                oleh {{ $order->cancelled_by_name ?? 'Admin' }}
                @if ($order->cancel_reason) — "{{ $order->cancel_reason }}" @endif
              </span>
            </div>
          @endif

          <form method="POST" action="{{ route('admin.aqwa.order.cancelPayment', $order->id) }}"
                data-confirm="Batalkan pembayaran pesanan ini? Membership yang aktif akan dibatalkan.">
            @csrf

            <div style="margin-bottom:12px">
              <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">
                Alasan pembatalan
              </label>
              <textarea name="reason" rows="2" required
                        placeholder="Mis. salah verifikasi, seharusnya pesanan lain"
                        style="width:100%;padding:10px 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px;resize:vertical"></textarea>
            </div>

            <button type="submit" class="adm-btn adm-btn-ghost adm-btn-sm"
                    style="width:100%;justify-content:center;color:var(--danger)">
              <i class="fa-solid fa-rotate-left"></i> Batalkan pembayaran
            </button>
          </form>
        </div>
      @endif

      <div class="adm-card">
        <div class="adm-card-head"><h3>Status</h3></div>
        <div class="aq-empty" style="padding:24px">
          <i class="fa-solid fa-circle-check" style="color:var(--ok)"></i>
          <h4>Pesanan {{ $order->status_label }}</h4>
          <p>Tidak ada tindakan yang diperlukan.</p>
        </div>
      </div>
    @endif
  </div>
</div>

@endsection

@push('styles')
<style>
  @media (max-width: 980px) {
    .aq-detail-grid { grid-template-columns: 1fr !important; }
  }
</style>
@endpush

@push('scripts')
<script>
(function () {
  var wrap = document.getElementById('aqPayRows');
  var addBtn = document.getElementById('aqPayAdd');
  if (!wrap || !addBtn) return;

  var methods = @json($methodOptions ?? []);
  var today = @json(now('Asia/Jakarta')->toDateString());
  var outstanding = {{ (int) $order->outstanding }};

  // Metode default mengikuti metode yang dipilih member saat checkout,
  // bukan selalu 'Bayar di Tempat'.
  var defaultMethod = @json($order->payment_method_code ?? $order->payment_type ?? '');
  var index = 0;

  function rowTemplate(i) {
    var opts = methods.map(function (m) {
      var sel = (m.code === defaultMethod) ? ' selected' : '';
      return '<option value="' + m.code + '"' + sel + '>' + m.label + '</option>';
    }).join('');

    return ''
      + '<div class="aq-pay-row" data-row="' + i + '" style="border:1px solid var(--line);border-radius:10px;padding:12px;background:#fff">'
      + '  <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:8px">'
      + '    <strong style="font-size:12px;color:var(--muted)">Pembayaran ' + (i + 1) + '</strong>'
      + '    <button type="button" class="aq-pay-remove adm-btn adm-btn-ghost adm-btn-sm" style="color:var(--danger);padding:2px 8px">'
      + '      <i class="fa-solid fa-xmark"></i>'
      + '    </button>'
      + '  </div>'
      + '  <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px;margin-bottom:8px">'
      + '    <label style="display:block">'
      + '      <span style="display:block;font-size:10.5px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:4px">Metode</span>'
      + '      <select name="payments[' + i + '][method_code]" style="width:100%;height:38px;padding:0 10px;border:1px solid var(--line-strong);border-radius:9px;background:#fff;font-size:12.5px">'
      + opts
      + '      </select>'
      + '    </label>'
      + '    <label style="display:block">'
      + '      <span style="display:block;font-size:10.5px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:4px">Nominal</span>'
      + '      <input type="number" name="payments[' + i + '][amount]" min="1" step="1" required'
      + '             style="width:100%;height:38px;padding:0 10px;border:1px solid var(--line-strong);border-radius:9px;background:#fff;font-size:12.5px">'
      + '    </label>'
      + '  </div>'
      + '  <div style="display:grid;grid-template-columns:1fr 1fr;gap:8px">'
      + '    <label style="display:block">'
      + '      <span style="display:block;font-size:10.5px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:4px">Tanggal</span>'
      + '      <input type="date" name="payments[' + i + '][paid_at]" value="' + today + '" max="' + today + '"'
      + '             style="width:100%;height:38px;padding:0 10px;border:1px solid var(--line-strong);border-radius:9px;background:#fff;font-size:12.5px">'
      + '    </label>'
      + '    <label style="display:block">'
      + '      <span style="display:block;font-size:10.5px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:4px">Catatan</span>'
      + '      <input type="text" name="payments[' + i + '][note]" maxlength="255" placeholder="opsional"'
      + '             style="width:100%;height:38px;padding:0 10px;border:1px solid var(--line-strong);border-radius:9px;background:#fff;font-size:12.5px">'
      + '    </label>'
      + '  </div>'
      + '</div>';
  }

  function addRow() {
    var div = document.createElement('div');
    div.innerHTML = rowTemplate(index);
    var row = div.firstElementChild;
    wrap.appendChild(row);

    // Baris pertama: isi nominal dengan sisa tagihan supaya cepat.
    if (index === 0 && outstanding > 0) {
      var amount = row.querySelector('input[name$="[amount]"]');
      if (amount) amount.value = outstanding;
    }

    row.querySelector('.aq-pay-remove').addEventListener('click', function () {
      if (wrap.querySelectorAll('.aq-pay-row').length <= 1) return;
      row.remove();
    });

    index++;
  }

  addBtn.addEventListener('click', addRow);
  addRow();
})();
</script>
@endpush
