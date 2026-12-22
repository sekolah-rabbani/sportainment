@extends('admin.aqwa.layouts.app')

@section('title', 'Membership AQWA')
@section('crumb', 'Operasional')
@section('heading', 'Membership')

@section('content')

<div class="aq-stats">
  <div class="aq-stat is-dark">
    <div class="aq-stat-label">Aktif</div>
    <div class="aq-stat-value">{{ number_format($hitung['active'], 0, ',', '.') }}</div>
    <div class="aq-stat-sub">berlaku hari ini</div>
  </div>
  <div class="aq-stat">
    <div class="aq-stat-label">Akan datang</div>
    <div class="aq-stat-value">{{ number_format($hitung['upcoming'], 0, ',', '.') }}</div>
    <div class="aq-stat-sub">belum mulai</div>
  </div>
  <div class="aq-stat">
    <div class="aq-stat-label">Kadaluwarsa</div>
    <div class="aq-stat-value">{{ number_format($hitung['expired'], 0, ',', '.') }}</div>
    <div class="aq-stat-sub">sudah berakhir</div>
  </div>
  <div class="aq-stat is-yellow">
    <div class="aq-stat-label">Total</div>
    <div class="aq-stat-value">{{ number_format($hitung['all'], 0, ',', '.') }}</div>
    <div class="aq-stat-sub">semua membership</div>
  </div>
</div>

<div class="adm-card">
  <div class="adm-card-head">
    <h3>Daftar Membership</h3>
    <button type="button" class="adm-btn adm-btn-primary adm-btn-sm" data-mb-new>
      <i class="fa-solid fa-plus"></i> Buat Membership Manual
    </button>
  </div>

  <form method="POST" action="{{ route('admin.aqwa.membership.store') }}" id="mbNewForm"
        style="display:none;padding:14px;border-radius:12px;background:rgba(39,58,87,.04);margin-bottom:14px">
    @csrf
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:10px">
      <label style="display:block;grid-column:1/-1">
        <span style="font-size:11px;font-weight:700;color:var(--muted)">Member</span>
        <input type="hidden" name="user_id" id="mbUserId" value="{{ old('user_id') }}" required>
        <div id="mbUserPicked" style="display:none;align-items:center;gap:10px;padding:9px 12px;border:1px solid var(--line-strong);border-radius:9px;background:#fff">
          <span id="mbUserPickedText" style="flex:1;font-size:13px;font-weight:600"></span>
          <button type="button" class="adm-btn adm-btn-ghost adm-btn-sm" data-mb-user-clear>Ganti</button>
        </div>
        <div id="mbUserSearchWrap">
          <input type="search" id="mbUserSearch" autocomplete="off"
                 placeholder="Cari nama / email / nomor HP / kode member..."
                 style="width:100%;height:38px;padding:0 10px;border:1px solid var(--line-strong);border-radius:9px;font-size:13px">
          <div id="mbUserResults" style="display:none;margin-top:6px;max-height:260px;overflow:auto;border:1px solid var(--line-strong);border-radius:10px;background:#fff;box-shadow:0 8px 24px rgba(17,16,48,.10)"></div>
          <p style="margin:6px 0 0;font-size:11px;color:var(--muted)">
            Ketik minimal 2 karakter. Member yang masih punya membership aktif akan ditolak.
          </p>
        </div>
      </label>
      <label style="display:block">
        <span style="font-size:11px;font-weight:700;color:var(--muted)">Paket</span>
        <select name="plan_id" required style="width:100%;height:38px;padding:0 10px;border:1px solid var(--line-strong);border-radius:9px;font-size:13px">
          @foreach ($plans->where('is_visit', false)->where('type', '!=', 'pt') as $p)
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
      <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm">Simpan Membership</button>
      <button type="button" class="adm-btn adm-btn-ghost adm-btn-sm" data-mb-cancel>Batal</button>
    </div>
    <p style="margin:10px 0 0;font-size:11px;color:var(--muted)">
      Order lunas dibuat otomatis supaya membership punya jejak transaksi dan masuk rekap penerimaan.
      Tanggal mulai mengikuti tanggal pembayaran.
    </p>
  </form>

  <form method="GET" action="{{ route('admin.aqwa.membership.index') }}" class="aq-filters">
    <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama, email, HP, atau kode member">
    <select name="status">
      <option value="active" @selected($status === 'active')>Aktif</option>
      <option value="upcoming" @selected($status === 'upcoming')>Akan datang</option>
      <option value="expired" @selected($status === 'expired')>Kadaluwarsa</option>
      <option value="all" @selected($status === 'all')>Semua</option>
    </select>
    <select name="plan">
      <option value="">Semua paket</option>
      @foreach ($plans as $plan)
        <option value="{{ $plan->id }}" @selected(request('plan') == $plan->id)>{{ $plan->name }}</option>
      @endforeach
    </select>
    <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm">
      <i class="fa-solid fa-filter"></i> Filter
    </button>
    @if (request()->hasAny(['q', 'status', 'plan']))
      <a class="adm-btn adm-btn-ghost adm-btn-sm" href="{{ route('admin.aqwa.membership.index') }}">Reset</a>
    @endif
  </form>

  @if ($memberships->count())
    <div class="aq-table-wrap">
      <table class="aq-table">
        <thead>
          <tr>
            <th>Member</th>
            <th>Kode</th>
            <th>Paket</th>
            <th>Mulai</th>
            <th>Berakhir</th>
            <th>Sisa</th>
            <th>Status</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($memberships as $m)
            <tr>
              <td class="strong">
                {{ $m->user?->name ?? '—' }}
                <div style="font-size:11px;color:var(--muted);font-weight:500">{{ $m->user?->gender_label }}</div>
              </td>
              <td class="num">{{ $m->member_code }}</td>
              <td>{{ $m->plan?->name ?? '—' }}</td>
              <td class="num">{{ $m->starts_at->format('d M Y') }}</td>
              <td class="num">{{ $m->ends_at->format('d M Y') }}</td>
              <td class="num">{{ $m->days_left }} hari</td>
              <td>
                <span class="aq-badge {{ $m->status_badge }}">
                  {{ $m->status_label }}
                </span>
              </td>
              <td>
                <a class="adm-btn adm-btn-ghost adm-btn-sm" href="{{ route('admin.aqwa.membership.show', $m->id) }}">Detail</a>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>

    <div style="margin-top:14px">{{ $memberships->links() }}</div>
  @else
    <div class="aq-empty">
      <i class="fa-solid fa-id-card"></i>
      <h4>Belum ada membership</h4>
      <p>Tidak ada data yang cocok dengan filter.</p>
    </div>
  @endif
</div>

@endsection

@push('scripts')
<script>
(function () {
  var form = document.getElementById('mbNewForm');
  if (! form) return;

  var open = document.querySelector('[data-mb-new]');
  var close = document.querySelector('[data-mb-cancel]');

  function show() { form.style.display = 'block'; form.scrollIntoView({ behavior: 'smooth', block: 'center' }); }
  function hide() { form.style.display = 'none'; }

  if (open) open.addEventListener('click', show);
  if (close) close.addEventListener('click', hide);

  if ({{ $errors->any() ? 'true' : 'false' }}) show();

  var search = document.getElementById('mbUserSearch');
  var results = document.getElementById('mbUserResults');
  var hidden = document.getElementById('mbUserId');
  var picked = document.getElementById('mbUserPicked');
  var pickedText = document.getElementById('mbUserPickedText');
  var searchWrap = document.getElementById('mbUserSearchWrap');
  var timer = null;
  var lastQuery = '';

  function esc(s) {
    return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) {
      return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
    });
  }

  function pick(item) {
    hidden.value = item.id;
    pickedText.textContent = item.name
      + (item.member_code ? ' · ' + item.member_code : '')
      + (item.gender_label ? ' · ' + item.gender_label : '');
    picked.style.display = 'flex';
    searchWrap.style.display = 'none';
    results.style.display = 'none';
    results.innerHTML = '';
    search.value = '';
    lastQuery = '';
  }

  function clearPick() {
    hidden.value = '';
    picked.style.display = 'none';
    searchWrap.style.display = 'block';
    search.focus();
  }

  function render(items) {
    if (! items.length) {
      results.innerHTML = '<div style="padding:12px;font-size:12px;color:var(--muted)">Member tidak ditemukan.</div>';
      results.style.display = 'block';
      return;
    }

    results.innerHTML = items.map(function (it, i) {
      var meta = [];
      if (it.member_code) meta.push(it.member_code);
      if (it.phone) meta.push(it.phone);
      meta.push(it.membership ? 'Member s/d ' + it.membership.ends_at : 'Tanpa membership aktif');

      return '<button type="button" data-idx="' + i + '" style="display:block;width:100%;text-align:left;padding:10px 12px;border:0;border-bottom:1px solid var(--line);background:#fff;cursor:pointer">'
        + '<div style="font-size:13px;font-weight:700;color:var(--ink)">' + esc(it.name)
        + ' <span style="font-weight:500;color:var(--muted)">· ' + esc(it.gender_label) + '</span></div>'
        + '<div style="font-size:11px;color:var(--muted);margin-top:2px">' + esc(meta.join(' · ')) + '</div>'
        + '</button>';
    }).join('');

    results.style.display = 'block';

    results.querySelectorAll('button[data-idx]').forEach(function (btn) {
      btn.addEventListener('click', function () {
        pick(items[parseInt(btn.getAttribute('data-idx'), 10)]);
      });
    });
  }

  function doSearch(q) {
    if (q.length < 2) { results.style.display = 'none'; return; }

    fetch('{{ route('admin.aqwa.member.lookup') }}?q=' + encodeURIComponent(q), {
      headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
    })
      .then(function (r) { return r.json(); })
      .then(function (json) { render(json.items || []); })
      .catch(function () {
        results.innerHTML = '<div style="padding:12px;font-size:12px;color:#b42318">Gagal mencari member.</div>';
        results.style.display = 'block';
      });
  }

  if (search) {
    search.addEventListener('input', function () {
      var q = search.value.trim();
      if (q === lastQuery) return;
      lastQuery = q;
      clearTimeout(timer);
      timer = setTimeout(function () { doSearch(q); }, 250);
    });
  }

  var clearBtn = document.querySelector('[data-mb-user-clear]');
  if (clearBtn) clearBtn.addEventListener('click', clearPick);

  if (hidden && hidden.value) {
    pickedText.textContent = 'Member #' + hidden.value + ' (dipilih sebelumnya)';
    picked.style.display = 'flex';
    searchWrap.style.display = 'none';
  }
})();
</script>
@endpush
