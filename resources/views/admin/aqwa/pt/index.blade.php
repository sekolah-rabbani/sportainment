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
      <label style="display:block;grid-column:1/-1">
        <span style="font-size:11px;font-weight:700;color:var(--muted)">Member</span>
        <input type="hidden" name="user_id" id="ptUserId" value="{{ old('user_id') }}" required>
        <div id="ptUserPicked" style="display:none;align-items:center;gap:10px;padding:9px 12px;border:1px solid var(--line-strong);border-radius:9px;background:#fff">
          <span id="ptUserPickedText" style="flex:1;font-size:13px;font-weight:600"></span>
          <button type="button" class="adm-btn adm-btn-ghost adm-btn-sm" data-pt-user-clear>Ganti</button>
        </div>
        <div id="ptUserSearchWrap">
          <input type="search" id="ptUserSearch" autocomplete="off"
                 placeholder="Cari nama / email / nomor HP / kode member..."
                 style="width:100%;height:38px;padding:0 10px;border:1px solid var(--line-strong);border-radius:9px;font-size:13px">
          <div id="ptUserResults" style="display:none;margin-top:6px;max-height:260px;overflow:auto;border:1px solid var(--line-strong);border-radius:10px;background:#fff;box-shadow:0 8px 24px rgba(17,16,48,.10)"></div>
          <p id="ptUserHint" style="margin:6px 0 0;font-size:11px;color:var(--muted)">
            Ketik minimal 2 karakter. Pilih member dari daftar hasil pencarian.
          </p>
        </div>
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
        <select name="trainer_id" id="ptTrainer" style="width:100%;height:38px;padding:0 10px;border:1px solid var(--line-strong);border-radius:9px;font-size:13px">
          <option value="">— Belum di-assign —</option>
          @foreach ($trainers as $t)
            <option value="{{ $t->id }}" data-gender="{{ $t->gender }}" @selected(old('trainer_id') == $t->id)>
              {{ $t->name }} ({{ $t->gender_label }})
            </option>
          @endforeach
        </select>
        <span id="ptTrainerHint" style="display:none;margin-top:4px;font-size:11px;color:var(--muted)"></span>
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

  // ---- Pencarian member ----
  var search = document.getElementById('ptUserSearch');
  var results = document.getElementById('ptUserResults');
  var hidden = document.getElementById('ptUserId');
  var picked = document.getElementById('ptUserPicked');
  var pickedText = document.getElementById('ptUserPickedText');
  var searchWrap = document.getElementById('ptUserSearchWrap');
  var hint = document.getElementById('ptUserHint');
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

    filterTrainers(item.gender);
  }

  // Coach harus sesuai gender member. Sembunyikan yang tidak cocok supaya
  // admin tidak salah pilih (server tetap memvalidasi).
  function filterTrainers(gender) {
    var sel = document.getElementById('ptTrainer');
    var hint = document.getElementById('ptTrainerHint');
    if (! sel) return;

    var shown = 0;

    Array.prototype.forEach.call(sel.options, function (opt) {
      if (! opt.value) return;
      var ok = ! gender || opt.getAttribute('data-gender') === gender;
      opt.hidden = ! ok;
      opt.disabled = ! ok;
      if (ok) shown++;
    });

    if (sel.value && sel.selectedOptions[0] && sel.selectedOptions[0].disabled) {
      sel.value = '';
    }

    if (hint) {
      if (gender && shown === 0) {
        hint.textContent = 'Belum ada coach untuk kategori ini. Paket akan dibuat tanpa coach.';
        hint.style.display = 'block';
      } else {
        hint.style.display = 'none';
      }
    }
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
      if (it.membership) meta.push('Member s/d ' + it.membership.ends_at);
      else meta.push('Tanpa membership aktif');
      if (it.pt) meta.push('PT ' + it.pt.remaining + '/' + it.pt.total + ' sisa');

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

  var clearBtn = document.querySelector('[data-pt-user-clear]');
  if (clearBtn) clearBtn.addEventListener('click', clearPick);

  // Kalau ada old() value (validasi gagal), tampilkan sebagai terpilih.
  if (hidden && hidden.value) {
    pickedText.textContent = 'Member #' + hidden.value + ' (dipilih sebelumnya)';
    picked.style.display = 'flex';
    searchWrap.style.display = 'none';
  }
})();
</script>
@endpush
