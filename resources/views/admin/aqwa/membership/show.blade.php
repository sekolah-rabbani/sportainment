@extends('admin.aqwa.layouts.app')

@section('title', 'Membership — ' . ($membership->user?->name ?? 'Detail'))
@section('crumb', 'Membership')
@section('heading', 'Detail Membership')

@section('content')

<div style="display:grid;grid-template-columns:minmax(0,1.5fr) minmax(0,1fr);gap:16px;align-items:start" class="aq-detail-grid">

  <div>
    <div class="adm-card" style="margin-bottom:16px">
      <div class="adm-card-head">
        <h3>{{ $membership->user?->name ?? '—' }}</h3>
        <a class="adm-btn adm-btn-ghost adm-btn-sm" href="{{ route('admin.aqwa.membership.index') }}">
          <i class="fa-solid fa-arrow-left"></i> Kembali
        </a>
      </div>

      <div class="aq-member-rows" style="margin-top:0">
        <div class="aq-member-row" style="border-color:var(--line)">
          <span style="color:var(--muted)">Kode member</span>
          <strong>{{ $membership->member_code }}</strong>
        </div>
        <div class="aq-member-row" style="border-color:var(--line)">
          <span style="color:var(--muted)">Paket</span>
          <strong>{{ $membership->plan?->name ?? '—' }}</strong>
        </div>
        <div class="aq-member-row" style="border-color:var(--line)">
          <span style="color:var(--muted)">Masa aktif</span>
          <strong>{{ $membership->starts_at->format('d M Y') }} – {{ $membership->ends_at->format('d M Y') }}</strong>
        </div>
        <div class="aq-member-row" style="border-color:var(--line)">
          <span style="color:var(--muted)">Durasi</span>
          <strong>{{ $membership->total_days }} hari</strong>
        </div>
        <div class="aq-member-row" style="border-color:var(--line)">
          <span style="color:var(--muted)">Sisa hari</span>
          <strong>{{ $membership->days_left }} hari</strong>
        </div>
        <div class="aq-member-row" style="border-color:var(--line)">
          <span style="color:var(--muted)">Status</span>
          <strong>
            <span class="aq-badge {{ $membership->status_badge }}">
              {{ $membership->status_label }}
            </span>
          </strong>
        </div>
        @if ($membership->order)
          <div class="aq-member-row" style="border-color:var(--line)">
            <span style="color:var(--muted)">Pesanan</span>
            <strong>
              <a href="{{ route('admin.aqwa.order.show', $membership->order->id) }}" style="text-decoration:underline">
                {{ $membership->order->reference }}
              </a>
            </strong>
          </div>
        @endif
      </div>
    </div>

    {{-- DATA KARYAWAN (kalau akun ini terhubung ke NIK) --}}
    @if ($employeeLink)
      <div class="adm-card" style="margin-bottom:16px">
        <div class="adm-card-head">
          <h3>Data karyawan</h3>
          <span class="aq-badge {{ $employeeLink->isApproved() ? 'aq-badge-ok' : ($employeeLink->isRejected() ? 'aq-badge-danger' : 'aq-badge-warn') }}">
            {{ $employeeLink->statusLabel() }}
          </span>
        </div>

        <div class="aq-member-rows" style="margin-top:0">
          <div class="aq-member-row" style="border-color:var(--line)">
            <span style="color:var(--muted)">NIK</span>
            <strong><code>{{ $employeeLink->nik }}</code></strong>
          </div>
          <div class="aq-member-row" style="border-color:var(--line)">
            <span style="color:var(--muted)">Nama karyawan</span>
            <strong>{{ $employee?->nama ?? $employeeLink->employee_name ?? '—' }}</strong>
          </div>
          <div class="aq-member-row" style="border-color:var(--line)">
            <span style="color:var(--muted)">Status kontrak</span>
            <strong>
              @if ($employee)
                {{ (int) $employee->kontrak === 1 ? 'Aktif' : 'Tidak aktif' }}
              @else
                <span style="color:var(--muted)">Tidak ditemukan di HR</span>
              @endif
            </strong>
          </div>
          <div class="aq-member-row" style="border-color:var(--line)">
            <span style="color:var(--muted)">Hubungan</span>
            <strong>{{ $employeeLink->relationLabel() }}</strong>
          </div>
          <div class="aq-member-row" style="border-color:var(--line)">
            <span style="color:var(--muted)">Email karyawan</span>
            <strong style="font-size:12px">{{ $employeeLink->employee_email ?? 'Belum terdaftar di HR' }}</strong>
          </div>
        </div>

        <a href="{{ route('admin.aqwa.employee.index', ['q' => $employeeLink->nik]) }}"
           class="adm-btn adm-btn-ghost adm-btn-sm" style="margin-top:10px">
          <i class="fa-solid fa-id-card"></i> Kelola relasi NIK
        </a>
      </div>
    @endif

    {{-- RIWAYAT PRESENSI --}}
    <div class="adm-card" style="margin-bottom:16px">
      <div class="adm-card-head">
        <h3>Riwayat presensi</h3>
        <small>20 terakhir</small>
      </div>

      @if ($riwayat->count())
        <div class="aq-table-wrap">
          <table class="aq-table">
            <thead>
              <tr>
                <th>Tanggal</th>
                <th>Check-in</th>
                <th>Check-out</th>
                <th>Durasi</th>
                <th>Sumber</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($riwayat as $row)
                <tr>
                  <td class="strong">{{ $row->date->translatedFormat('d M Y') }}</td>
                  <td class="num">{{ $row->checked_in_at?->format('H:i') ?? '—' }}</td>
                  <td class="num">{{ $row->checked_out_at?->format('H:i') ?? '—' }}</td>
                  <td class="num">{{ $row->duration ?? '—' }}</td>
                  <td><span class="aq-badge aq-badge-muted">{{ $row->source_label }}</span></td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      @else
        <div class="aq-empty">
          <i class="fa-solid fa-calendar-xmark"></i>
          <h4>Belum ada presensi</h4>
          <p>Member ini belum pernah check-in.</p>
        </div>
      @endif
    </div>

    {{-- SEMUA MEMBERSHIP --}}
    <div class="adm-card">
      <div class="adm-card-head">
        <h3>Semua membership</h3>
        <small>{{ $semuaMembership->count() }} data</small>
      </div>

      <div class="aq-table-wrap">
        <table class="aq-table">
          <thead>
            <tr>
              <th>Kode</th>
              <th>Paket</th>
              <th>Mulai</th>
              <th>Berakhir</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            @foreach ($semuaMembership as $m)
              <tr>
                <td class="num">{{ $m->member_code }}</td>
                <td>{{ $m->plan?->name ?? '—' }}</td>
                <td class="num">{{ $m->starts_at->format('d M Y') }}</td>
                <td class="num">{{ $m->ends_at->format('d M Y') }}</td>
                <td>
                  <span class="aq-badge {{ $m->status_badge }}">
                    {{ $m->status_label }}
                  </span>
                </td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div>
    {{-- PERPANJANG (buat pesanan untuk member) --}}
    <div class="adm-card" style="margin-bottom:16px">
      <div class="adm-card-head">
        <h3>Perpanjang</h3>
        <span class="aq-badge aq-badge-muted">Member membayar sendiri</span>
      </div>

      <p style="font-size:11.5px;line-height:1.6;color:var(--muted);margin:0 0 12px">
        Membuat <strong>pesanan perpanjangan</strong> yang muncul di akun member.
        Member menyelesaikan pembayaran sendiri, lalu admin verifikasi seperti biasa.
        Nomor member tidak berubah.
      </p>

      <form method="POST" action="{{ route('admin.aqwa.membership.renew', $membership->id) }}">
        @csrf

        <div style="display:flex;flex-direction:column;gap:12px">
          <div>
            <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">
              Paket
            </label>
            <select name="plan_id" required
                    style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
              @foreach ($plans as $plan)
                <option value="{{ $plan->id }}" @selected($monthlyPlan && $plan->id === $monthlyPlan->id)>
                  {{ $plan->name }} — {{ $plan->duration_label }}
                </option>
              @endforeach
            </select>
          </div>

          <div>
            <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">
              Metode pembayaran
            </label>
            <select name="method" required
                    style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
              @if ($kpkEligible)
                <option value="kpk">KPK (Kredit Pembelanjaan Karyawan)</option>
              @endif

              @foreach ($paymentMethods as $pm)
                @continue($pm['code'] === 'kpk')
                <option value="{{ $pm['code'] }}">
                  {{ $pm['name'] }} ({{ $pm['type_label'] }}){{ $pm['is_available'] ? '' : ' — tidak tersedia' }}
                </option>
              @endforeach
            </select>

            @if ($kpkEligible)
              <p style="margin:6px 0 0;font-size:11px;line-height:1.5;color:var(--muted)">
                KPK tersedia karena akun ini terhubung ke NIK karyawan dan
                tagihan berikutnya jatuh dalam 1 bulan ke depan.
              </p>
            @elseif ($employeeLink)
              <p style="margin:6px 0 0;font-size:11px;line-height:1.5;color:var(--muted)">
                KPK tidak ditampilkan: {{ $employeeLink->isApproved() ? 'tagihan berikutnya masih lebih dari 1 bulan ke depan' : 'relasi NIK belum disetujui' }}.
              </p>
            @endif

            <p style="margin:8px 0 0;padding:8px 10px;border-radius:8px;background:#f7f7fa;font-size:11px;line-height:1.55;color:var(--muted)">
              <strong style="color:var(--ink)">Catatan:</strong>
              metode yang dipilih di sini menjadi
              <strong>status pembayaran</strong> di akun member (mis. "Transfer Manual — BCA Syariah").
              Member hanya melihat statusnya, tidak bisa mengubahnya.
              Admin bisa memilih bank spesifik supaya instruksi transfer di halaman pesanan member tepat.
            </p>
          </div>

          <div>
            <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">
              Catatan untuk member <em style="font-weight:600;text-transform:none;letter-spacing:0">(opsional)</em>
            </label>
            <input type="text" name="note" maxlength="500" placeholder="Mis. perpanjangan KPK Februari"
                   style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
          </div>

          <label style="display:flex;align-items:flex-start;gap:9px;font-size:12px;cursor:pointer;padding:10px;border:1px solid var(--line);border-radius:10px;background:#fff">
            <input type="checkbox" name="activate_now" value="1" style="margin-top:2px">
            <span>
              <strong style="display:block">Langsung aktifkan sekarang</strong>
              <small style="color:var(--muted);font-size:11px">
                Pakai kalau pembayaran sudah pasti (mis. KPK sudah disetujui HCD).
                Kalau tidak dicentang, member membayar sendiri dulu.
              </small>
            </span>
          </label>

          <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm" style="justify-content:center">
            <i class="fa-solid fa-plus"></i> Buat perpanjangan
          </button>
        </div>
      </form>
    </div>

    {{-- PERPANJANG LANGSUNG (tanpa pesanan) --}}
    {{-- UBAH STATUS --}}
    <div class="adm-card">
      <div class="adm-card-head"><h3>Ubah status</h3></div>

      <form method="POST" action="{{ route('admin.aqwa.membership.status', $membership->id) }}"
            data-confirm="Ubah status membership ini?">
        @csrf
        @method('PUT')

        <div style="display:flex;flex-direction:column;gap:12px">
          <select name="status" required
                  style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
            <option value="active" @selected($membership->status === 'active')>Aktif</option>
            <option value="pending" @selected($membership->status === 'pending')>Menunggu</option>
            <option value="expired" @selected($membership->status === 'expired')>Kadaluwarsa</option>
            <option value="cancelled" @selected($membership->status === 'cancelled')>Dibatalkan</option>
          </select>

          <button type="submit" class="adm-btn adm-btn-ghost adm-btn-sm" style="justify-content:center">
            Simpan status
          </button>
        </div>
      </form>
    </div>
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
