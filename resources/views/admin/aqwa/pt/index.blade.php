@extends('admin.aqwa.layouts.app')

@section('title', 'Paket Personal Trainer')
@section('crumb', 'Pelanggan')
@section('heading', 'Paket Personal Trainer')

@section('content')

<div class="aq-stats">
  <div class="aq-stat is-yellow">
    <div class="aq-stat-label">Menunggu PT</div>
    <div class="aq-stat-value">{{ $stats['pending'] }}</div>
  </div>
  <div class="aq-stat is-dark">
    <div class="aq-stat-label">Aktif</div>
    <div class="aq-stat-value">{{ $stats['active'] }}</div>
  </div>
  <div class="aq-stat">
    <div class="aq-stat-label">Selesai</div>
    <div class="aq-stat-value">{{ $stats['completed'] }}</div>
  </div>
  <div class="aq-stat">
    <div class="aq-stat-label">Kadaluwarsa</div>
    <div class="aq-stat-value">{{ $stats['expired'] }}</div>
  </div>
</div>

<div class="adm-card">
  <div class="adm-card-head">
    <h3>Paket PT Member</h3>
    <button type="button" class="adm-btn adm-btn-primary adm-btn-sm" data-pt-new>
      <i class="fa-solid fa-plus"></i> Buat Paket Manual
    </button>
  </div>

  <form method="POST" action="{{ route('admin.aqwa.pt.store') }}" id="ptNewForm" style="display:none;padding:14px;border-radius:12px;background:rgba(39,58,87,.04);margin-bottom:14px">
    @csrf
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:10px">
      <label style="display:block">
        <span style="font-size:11px;font-weight:700;color:var(--muted)">ID / Email Member</span>
        <input type="number" name="user_id" required placeholder="mis. 11"
               value="{{ old('user_id') }}"
               style="width:100%;height:38px;padding:0 10px;border:1px solid var(--line-strong);border-radius:9px;font-size:13px">
      </label>
      <label style="display:block">
        <span style="font-size:11px;font-weight:700;color:var(--muted)">Paket PT</span>
        <select name="plan_id" required style="width:100%;height:38px;padding:0 10px;border:1px solid var(--line-strong);border-radius:9px;font-size:13px">
          @foreach ($plans as $p)
            <option value="{{ $p->id }}" @selected(old('plan_id') == $p->id)>
              {{ $p->name }} - Rp{{ number_format($p->effective_price, 0, ',', '.') }}
            </option>
          @endforeach
        </select>
      </label>
      <label style="display:block">
        <span style="font-size:11px;font-weight:700;color:var(--muted)">Tanggal Bayar</span>
        <input type="date" name="paid_date" required value="{{ old('paid_date', now('Asia/Jakarta')->toDateString()) }}"
               style="width:100%;height:38px;padding:0 10px;border:1px solid var(--line-strong);border-radius:9px;font-size:13px">
      </label>
      <label style="display:block">
        <span style="font-size:11px;font-weight:700;color:var(--muted)">Personal Trainer</span>
        <select name="trainer_id" style="width:100%;height:38px;padding:0 10px;border:1px solid var(--line-strong);border-radius:9px;font-size:13px">
          <option value="">— Belum di-assign —</option>
          @foreach ($trainers as $t)
            <option value="{{ $t->id }}" @selected(old('trainer_id') == $t->id)>
              {{ $t->name }} ({{ $t->gender_label }})
            </option>
          @endforeach
        </select>
      </label>
      <label style="display:block">
        <span style="font-size:11px;font-weight:700;color:var(--muted)">Metode Bayar</span>
        <select name="payment_method" style="width:100%;height:38px;padding:0 10px;border:1px solid var(--line-strong);border-radius:9px;font-size:13px">
          @foreach ($methods as $m)
            <option value="{{ $m->code }}" @selected(old('payment_method') === $m->code)>{{ $m->name }}</option>
          @endforeach
        </select>
      </label>
      <label style="display:block">
        <span style="font-size:11px;font-weight:700;color:var(--muted)">Catatan</span>
        <input type="text" name="note" value="{{ old('note') }}" placeholder="mis. bayar tunai di tempat"
               style="width:100%;height:38px;padding:0 10px;border:1px solid var(--line-strong);border-radius:9px;font-size:13px">
      </label>
    </div>
    <div style="display:flex;gap:8px;margin-top:12px">
      <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm">Simpan Paket</button>
      <button type="button" class="adm-btn adm-btn-ghost adm-btn-sm" data-pt-cancel>Batal</button>
    </div>
    <p style="margin:10px 0 0;font-size:11px;color:var(--muted)">
      Order PT lunas dibuat otomatis supaya paket punya jejak transaksi dan masuk rekap penerimaan.
    </p>
  </form>

  <form method="GET" action="{{ route('admin.aqwa.pt.index') }}" class="aq-filters">
    <input type="search" name="q" value="{{ $search }}" placeholder="Cari nama / HP / kode member">
    <select name="status">
      <option value="active" @selected($status === 'active')>Aktif & menunggu</option>
      <option value="pending" @selected($status === 'pending')>Menunggu PT</option>
      <option value="done" @selected($status === 'done')>Selesai / kadaluwarsa</option>
      <option value="all" @selected($status === 'all')>Semua</option>
    </select>
    <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm">Cari</button>
    <a class="adm-btn adm-btn-ghost adm-btn-sm" href="{{ route('admin.aqwa.pt.index') }}">Reset</a>
  </form>

  @if ($items->count())
    <div class="aq-table-wrap">
      <table class="aq-table">
        <thead>
          <tr>
            <th>Member</th>
            <th>Paket</th>
            <th>Sesi</th>
            <th>Masa berlaku</th>
            <th>PT</th>
            <th>Status</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($items as $item)
            <tr>
              <td>
                <div class="strong">{{ $item->user?->name ?? '-' }}</div>
                <div style="font-size:11px;color:var(--muted)">
                  {{ $item->user?->phone ?? '' }}
                  @if ($item->user?->member_code)
                    &middot; {{ $item->user->member_code }}
                  @endif
                </div>
              </td>
              <td>{{ $item->package_name }}</td>
              <td class="num">{{ $item->used_sessions }} / {{ $item->total_sessions }}</td>
              <td class="num">
                {{ $item->starts_at?->format('d M Y') }} – {{ $item->expires_at?->format('d M Y') }}
                @if ($item->status === 'active' && ! $item->is_expired)
                  <div style="font-size:11px;color:var(--muted)">{{ $item->days_left }} hari lagi</div>
                @endif
              </td>
              <td>
                @if ($item->trainer)
                  {{ $item->trainer->name }}
                @else
                  <span class="aq-badge aq-badge-warn">Belum di-assign</span>
                @endif
              </td>
              <td>
                <span class="aq-badge aq-badge-{{ $item->status_badge }}">{{ $item->status_label }}</span>
              </td>
              <td>
                <a class="adm-btn adm-btn-ghost adm-btn-sm" href="{{ route('admin.aqwa.pt.show', $item->id) }}">Kelola</a>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>

    <div style="margin-top:14px">{{ $items->links() }}</div>
  @else
    <div class="aq-empty">
      <i class="fa-solid fa-user-tie"></i>
      <h4>Belum ada paket PT</h4>
      <p>Paket PT muncul otomatis setelah pembayaran order yang menyertakan PT diverifikasi,
         atau bisa dibuat manual lewat tombol "Buat Paket Manual".</p>
    </div>
  @endif
</div>

@endsection

@push('scripts')
<script>
(function () {
  var form = document.getElementById('ptNewForm');
  if (! form) return;

  var open = document.querySelector('[data-pt-new]');
  var close = document.querySelector('[data-pt-cancel]');

  function show() { form.style.display = 'block'; form.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
  function hide() { form.style.display = 'none'; }

  if (open) open.addEventListener('click', show);
  if (close) close.addEventListener('click', hide);

  // Buka otomatis kalau ada error validasi.
  if (form.querySelector('.is-invalid') || {{ $errors->any() ? 'true' : 'false' }}) show();
})();
</script>
@endpush
