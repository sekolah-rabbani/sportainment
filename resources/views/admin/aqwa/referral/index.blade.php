@extends('admin.aqwa.layouts.app')

@section('title', 'Referral & Voucher')
@section('crumb', 'Pelanggan')
@section('heading', 'Referral & Voucher')

@section('content')

@if (session('success'))
  <div class="adm-alert adm-alert-ok" style="margin-bottom:16px">
    <i class="fa-solid fa-circle-check"></i> <span>{{ session('success') }}</span>
  </div>
@endif
@if (session('error'))
  <div class="adm-alert adm-alert-danger" style="margin-bottom:16px">
    <i class="fa-solid fa-circle-exclamation"></i> <span>{{ session('error') }}</span>
  </div>
@endif

<div style="display:grid;grid-template-columns:minmax(0,1.4fr) minmax(0,1fr);gap:16px;align-items:start" class="aq-detail-grid">

  {{-- PENGATURAN --}}
  <div>
    <div class="adm-card" style="margin-bottom:16px">
      <div class="adm-card-head">
        <h3>Pengaturan referral</h3>
        <span class="aq-badge {{ $settings['enabled'] ? 'aq-badge-ok' : 'aq-badge-muted' }}">
          {{ $settings['enabled'] ? 'Aktif' : 'Nonaktif' }}
        </span>
      </div>

      <form method="POST" action="{{ route('admin.aqwa.referral.settings') }}">
        @csrf
        @method('PUT')

        <div style="display:flex;flex-direction:column;gap:14px">

          <label style="display:flex;align-items:center;gap:10px;font-size:13px;cursor:pointer">
            <input type="checkbox" name="referral_enabled" value="1" @checked($settings['enabled'])>
            <span>Aktifkan program referral</span>
          </label>

          <label style="display:flex;align-items:flex-start;gap:10px;font-size:13px;cursor:pointer;padding:12px;border:1px solid var(--line);border-radius:10px;background:#fff">
            <input type="checkbox" name="referral_first_transaction_only" value="1" style="margin-top:2px" @checked($settings['first_transaction_only'])>
            <span>
              <strong style="display:block">Hanya untuk transaksi pertama</strong>
              <small style="color:var(--muted);font-size:11.5px">
                Kode referral hanya bisa dipakai member yang belum pernah punya
                transaksi lunas. Mencegah celah member lama membuat akun baru
                lalu memakai kode referralnya sendiri berulang kali.
              </small>
            </span>
          </label>

          <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
            <div>
              <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">
                Potongan (%)
              </label>
              <input type="number" name="referral_discount_percent" min="1" max="100"
                     value="{{ old('referral_discount_percent', $settings['percent']) }}" required
                     style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
            </div>

            <div>
              <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">
                Maksimal potongan (Rp)
              </label>
              <input type="number" name="referral_max_discount" min="0"
                     value="{{ old('referral_max_discount', $settings['max_discount']) }}" required
                     style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
            </div>

            <div>
              <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">
                Masa berlaku (hari)
              </label>
              <input type="number" name="referral_valid_days" min="1" max="3650"
                     value="{{ old('referral_valid_days', $settings['valid_days']) }}" required
                     style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
            </div>

            <div>
              <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">
                Maks. voucher aktif
              </label>
              <input type="number" name="referral_max_active_vouchers" min="0" max="50"
                     value="{{ old('referral_max_active_vouchers', $settings['max_active']) }}" required
                     style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
            </div>
          </div>

          <div style="background:#f7f7fa;border:1px solid var(--line);border-radius:10px;padding:12px;font-size:12px;color:var(--muted)">
            <strong style="color:var(--ink)">Cara kerja:</strong>
            member memasukkan nomor HP atau kode member pengajak di kolom kode saat checkout.
            Setelah pembayaran lunas, pengajak menerima voucher {{ $settings['percent'] }}%
            (maks Rp{{ number_format($settings['max_discount'], 0, ',', '.') }}),
            berlaku {{ $settings['valid_days'] }} hari, hanya untuk dirinya.
            Maksimal {{ $settings['max_active'] }} voucher aktif per member — kalau penuh,
            referral berikutnya dilewati.
            @if ($settings['first_transaction_only'])
              Kode referral hanya berlaku untuk transaksi pertama member baru.
            @endif
          </div>

          <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm" style="justify-content:center">
            <i class="fa-solid fa-floppy-disk"></i> Simpan pengaturan
          </button>
        </div>
      </form>
    </div>

    {{-- DAFTAR REFERRAL --}}
    <div class="adm-card">
      <div class="adm-card-head">
        <h3>Daftar referral</h3>
        <small>{{ $referrals->total() }} catatan</small>
      </div>

      <form method="GET" action="{{ route('admin.aqwa.referral.index') }}"
            style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:14px">
        <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama / kode member"
               style="flex:1 1 180px;height:38px;padding:0 12px;border:1px solid var(--line-strong);border-radius:9px;background:#fff;font-size:12.5px">
        <select name="status" style="height:38px;padding:0 10px;border:1px solid var(--line-strong);border-radius:9px;background:#fff;font-size:12.5px">
          <option value="all" @selected($status === 'all')>Semua ({{ $hitung['all'] }})</option>
          <option value="pending" @selected($status === 'pending')>Menunggu ({{ $hitung['pending'] }})</option>
          <option value="rewarded" @selected($status === 'rewarded')>Diberikan ({{ $hitung['rewarded'] }})</option>
          <option value="skipped" @selected($status === 'skipped')>Dilewati ({{ $hitung['skipped'] }})</option>
        </select>
        <button type="submit" class="adm-btn adm-btn-ghost adm-btn-sm">Cari</button>
      </form>

      @if ($referrals->count())
        <div class="aq-table-wrap">
          <table class="aq-table">
            <thead>
              <tr>
                <th>Pengajak</th>
                <th>Diajak</th>
                <th>Status</th>
                <th>Voucher</th>
                <th>Tanggal</th>
              </tr>
            </thead>
            <tbody>
              @foreach ($referrals as $ref)
                <tr>
                  <td>
                    <strong>{{ $ref->referrer?->name ?? '—' }}</strong>
                    <div style="font-size:11px;color:var(--muted)">{{ $ref->referrer?->member_code }}</div>
                  </td>
                  <td>
                    {{ $ref->referee?->name ?? '—' }}
                    <div style="font-size:11px;color:var(--muted)">{{ $ref->referee?->member_code }}</div>
                  </td>
                  <td>
                    <span class="aq-badge {{ $ref->status === 'rewarded' ? 'aq-badge-ok' : ($ref->status === 'skipped' ? 'aq-badge-muted' : 'aq-badge-warn') }}">
                      {{ $ref->status_label }}
                    </span>
                  </td>
                  <td>
                    @if ($ref->voucher)
                      <code style="font-size:11px">{{ $ref->voucher->code }}</code>
                    @else
                      <span style="color:var(--muted)">—</span>
                    @endif
                  </td>
                  <td class="num">{{ $ref->created_at?->format('d M Y') }}</td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>

        <div style="margin-top:12px">{{ $referrals->links() }}</div>
      @else
        <div class="aq-empty" style="padding:28px">
          <i class="fa-solid fa-user-group"></i>
          <h4>Belum ada referral</h4>
          <p>Catatan muncul setelah member memakai kode referral saat checkout.</p>
        </div>
      @endif
    </div>
  </div>

  {{-- VOUCHER PERSONAL --}}
  <div>
    <div class="adm-card">
      <div class="adm-card-head">
        <h3>Voucher referral</h3>
        <small>30 terbaru</small>
      </div>

      @if ($vouchers->count())
        <div style="display:flex;flex-direction:column;gap:8px">
          @foreach ($vouchers as $v)
            @php
              $expired = $v->ends_at && $v->ends_at->isPast();
              $used = $v->used_count > 0;
            @endphp
            <div style="padding:10px 12px;border:1px solid var(--line);border-radius:10px;background:#fff">
              <div style="display:flex;justify-content:space-between;gap:8px;align-items:flex-start">
                <div style="min-width:0">
                  <code style="font-size:11.5px;font-weight:700">{{ $v->code }}</code>
                  <div style="font-size:11.5px;color:var(--muted);margin-top:2px">
                    {{ $v->owner?->name ?? '—' }}
                  </div>
                </div>
                <span class="aq-badge {{ $used ? 'aq-badge-muted' : ($expired ? 'aq-badge-danger' : 'aq-badge-ok') }}">
                  {{ $used ? 'Dipakai' : ($expired ? 'Kedaluwarsa' : 'Aktif') }}
                </span>
              </div>
              <div style="font-size:11px;color:var(--muted);margin-top:6px">
                {{ $v->label }}
                @if ($v->max_discount) &middot; maks Rp{{ number_format($v->max_discount, 0, ',', '.') }} @endif
                &middot; s/d {{ $v->ends_at?->format('d M Y') ?? '—' }}
              </div>
            </div>
          @endforeach
        </div>
      @else
        <div class="aq-empty" style="padding:24px">
          <i class="fa-solid fa-ticket"></i>
          <h4>Belum ada voucher</h4>
          <p>Voucher dibuat otomatis setelah pembayaran member yang dirujuk lunas.</p>
        </div>
      @endif
    </div>

    {{-- LOG EMAIL --}}
    <div class="adm-card" style="margin-top:16px">
      <div class="adm-card-head">
        <h3>Log email</h3>
        <small>{{ $emailStats['sent'] }} terkirim &middot; {{ $emailStats['failed'] }} gagal</small>
      </div>

      @if ($emailLogs->count())
        <div style="display:flex;flex-direction:column;gap:8px">
          @foreach ($emailLogs as $log)
            <div style="padding:10px 12px;border:1px solid var(--line);border-radius:10px;background:#fff">
              <div style="display:flex;justify-content:space-between;gap:8px;align-items:flex-start">
                <div style="min-width:0">
                  <strong style="display:block;font-size:12.5px;word-break:break-all">{{ $log->to_email }}</strong>
                  <small style="color:var(--muted);font-size:11px">{{ $log->template }} &middot; {{ $log->created_at?->format('d M H:i') }}</small>
                </div>
                <span class="aq-badge {{ $log->status === 'sent' ? 'aq-badge-ok' : ($log->status === 'failed' ? 'aq-badge-danger' : 'aq-badge-muted') }}">
                  {{ $log->status }}
                </span>
              </div>
              @if ($log->error)
                <div style="font-size:11px;color:var(--danger);margin-top:6px;word-break:break-word">
                  {{ \Illuminate\Support\Str::limit($log->error, 140) }}
                </div>
              @endif
            </div>
          @endforeach
        </div>
      @else
        <div class="aq-empty" style="padding:24px">
          <i class="fa-solid fa-envelope"></i>
          <h4>Belum ada log email</h4>
          <p>Email yang dipicu dari admin akan tercatat di sini.</p>
        </div>
      @endif
    </div>
  </div>
</div>

@endsection
