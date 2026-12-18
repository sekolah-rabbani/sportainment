@extends('admin.aqwa.layouts.app')

@section('title', 'Presensi AQWA')
@section('crumb', 'Operasional')
@section('heading', 'Presensi & Resepsionis')

@section('content')

<div class="aq-stats">
  <div class="aq-stat is-dark">
    <div class="aq-stat-label">Check-in hari ini</div>
    <div class="aq-stat-value">{{ $ringkasan['total'] }}</div>
    <div class="aq-stat-sub">{{ $now->translatedFormat('l, d F Y') }}</div>
  </div>
  <div class="aq-stat is-yellow">
    <div class="aq-stat-label">Di dalam</div>
    <div class="aq-stat-value">{{ $ringkasan['di_dalam'] }}</div>
    <div class="aq-stat-sub">belum check-out</div>
  </div>
  <div class="aq-stat">
    <div class="aq-stat-label">Selesai</div>
    <div class="aq-stat-value">{{ $ringkasan['selesai'] }}</div>
    <div class="aq-stat-sub">sudah check-out</div>
  </div>
</div>

<div class="aq-scan-panel" style="margin-bottom:16px">

  {{-- SCANNER --}}
  <div class="adm-card">
    <div class="adm-card-head">
      <h3>Scan QR</h3>
      <small>Kartu member / tiket visit</small>
    </div>

    <div class="aq-scanner" id="aqScanner">
      <div class="aq-scanner-idle" id="aqScannerIdle">
        <i class="fa-solid fa-camera"></i>
        <div>
          <strong style="display:block;color:#fff;font-size:13px">Kamera belum aktif</strong>
          <span style="font-size:11.5px">Tekan tombol di bawah untuk mulai memindai</span>
        </div>
      </div>
      <video id="aqScannerVideo" playsinline muted hidden></video>
      <div class="aq-scanner-frame" id="aqScannerFrame" hidden></div>
      <p class="aq-scanner-hint" id="aqScannerHint" hidden>Arahkan ke QR kartu member atau tiket</p>
    </div>

    <div style="display:flex;gap:8px;margin-top:12px;flex-wrap:wrap">
      <button type="button" class="adm-btn adm-btn-primary adm-btn-sm" id="aqScannerStart">
        <i class="fa-solid fa-camera"></i> Buka kamera
      </button>
      <button type="button" class="adm-btn adm-btn-ghost adm-btn-sm" id="aqScannerStop" hidden>
        <i class="fa-solid fa-stop"></i> Hentikan
      </button>
    </div>

    <div class="adm-alert adm-alert-danger" id="aqScannerError" hidden style="margin-top:12px">
      <i class="fa-solid fa-circle-exclamation"></i>
      <span id="aqScannerErrorText"></span>
    </div>

    <hr style="margin:16px 0;border:0;border-top:1px solid var(--line)">

    <form method="GET" action="{{ route('admin.aqwa.presensi.index') }}">
      <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">
        Atau cari manual
      </label>
      <div style="display:flex;gap:8px">
        <input type="search" name="q" value="{{ request('q') }}"
               placeholder="Nomor member, kode tiket, no HP, atau email"
               style="flex:1 1 auto;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
        <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm">
          <i class="fa-solid fa-magnifying-glass"></i> Cari
        </button>
      </div>
    </form>
  </div>

  {{-- HASIL --}}
  <div class="adm-card">
    <div class="adm-card-head">
      <h3>Hasil pencarian</h3>
      @if ($hasil)
        <span class="aq-badge aq-badge-navy">{{ $hasil['source'] }}</span>
      @endif
    </div>

    @if ($hasil && $hasil['user'])
      @php
        $u = $hasil['user'];
        $access = $status['access'];
        $open = $status['checked_in'];
        $att = $status['attendance'];
      @endphp

      <div class="aq-member-card">
        <div class="aq-member-card-top">
          @if ($u->memberPhotoExists())
            {{-- Foto besar supaya wajah jelas terlihat admin. Klik untuk
                 membuka ukuran penuh (lightbox). --}}
            <button type="button" class="aq-member-photo"
                    data-photo-src="{{ route('admin.aqwa.member.image.photo', $u->id) }}"
                    data-photo-name="{{ $u->name }}"
                    aria-label="Perbesar foto {{ $u->name }}">
              <img src="{{ route('admin.aqwa.member.image.photo', $u->id) }}" alt="Foto {{ $u->name }}">
              <span class="aq-member-photo-zoom" aria-hidden="true">
                <i class="fa-solid fa-expand"></i>
              </span>
            </button>
          @else
            <span class="aq-avatar aq-avatar--lg">{{ $u->initials }}</span>
          @endif
          <div class="aq-member-identity">
            <h3>{{ $u->name }}</h3>
            <div class="aq-member-meta">
              {{ $u->gender_label }}
              @if ($u->phone) &middot; {{ $u->phone }} @endif
            </div>
            @if ($hasil['membership'])
              <div class="aq-member-meta" style="margin-top:6px">
                <span class="aq-badge aq-badge-ok" style="font-size:9.5px">
                  {{ $hasil['membership']->member_code }}
                </span>
              </div>
            @endif
            @unless ($u->memberPhotoExists())
              <div class="aq-member-meta" style="margin-top:6px;font-size:11px;color:rgba(255,255,255,.45)">
                Foto member belum ada
              </div>
            @endunless
          </div>
        </div>

        <div class="aq-member-rows">
          @if ($hasil['membership'])
            <div class="aq-member-row">
              <span>Nomor member</span>
              <strong>{{ $hasil['membership']->member_code }}</strong>
            </div>
            <div class="aq-member-row">
              <span>Paket</span>
              <strong>{{ $hasil['membership']->plan?->name ?? '—' }}</strong>
            </div>
            <div class="aq-member-row">
              <span>Masa aktif</span>
              <strong>
                {{ $hasil['membership']->starts_at->format('d M Y') }} – {{ $hasil['membership']->ends_at->format('d M Y') }}
              </strong>
            </div>
            <div class="aq-member-row">
              <span>Sisa hari</span>
              <strong>{{ $hasil['membership']->days_left }} hari</strong>
            </div>
          @endif

          @if ($hasil['order'])
            <div class="aq-member-row">
              <span>Kode tiket</span>
              <strong>{{ $hasil['order']->checkin_code }}</strong>
            </div>
            <div class="aq-member-row">
              <span>Tanggal kunjungan</span>
              <strong>{{ $hasil['order']->visit_date?->translatedFormat('d F Y') ?? '—' }}</strong>
            </div>
          @endif

          <div class="aq-member-row">
            <span>Status akses</span>
            <strong style="color:{{ $access['ok'] ? '#7ee2b8' : '#ffb4b4' }}">
              {{ $access['ok'] ? 'Boleh masuk' : 'Tidak boleh' }}
            </strong>
          </div>

          @if (! $access['ok'])
            <div class="aq-member-row">
              <span>Alasan</span>
              <strong style="color:#ffb4b4;font-weight:600;font-size:11.5px">{{ $access['reason'] }}</strong>
            </div>
          @endif

          @if ($status['sessions']->count())
            <div class="aq-member-row">
              <span>Sesi hari ini</span>
              <strong>{{ $status['sessions']->count() }}x</strong>
            </div>
          @endif

          @if ($u->emergency_name)
            <div class="aq-member-row">
              <span>Kontak darurat</span>
              <strong style="font-size:11.5px">
                {{ $u->emergency_name }}
                @if ($u->emergency_relation) ({{ $u->emergency_relation }}) @endif
                @if ($u->emergency_phone) &middot; {{ $u->emergency_phone }} @endif
              </strong>
            </div>
          @endif
        </div>

        <div class="aq-member-actions">
          @if ($open)
            <form method="POST" action="{{ route('admin.aqwa.presensi.checkOut') }}" style="flex:1 1 auto">
              @csrf
              <input type="hidden" name="user_id" value="{{ $u->id }}">
              <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm" style="width:100%;justify-content:center">
                <i class="fa-solid fa-right-from-bracket"></i> Check-out sekarang
              </button>
            </form>
          @elseif ($access['ok'])
            <form method="POST" action="{{ route('admin.aqwa.presensi.checkIn') }}" style="flex:1 1 auto">
              @csrf
              <input type="hidden" name="user_id" value="{{ $u->id }}">
              <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm" style="width:100%;justify-content:center">
                <i class="fa-solid fa-right-to-bracket"></i>
                {{ $status['sessions']->isNotEmpty() ? 'Check-in sesi baru' : 'Check-in' }}
              </button>
            </form>
          @endif

          <a class="adm-btn adm-btn-ghost adm-btn-sm" href="{{ route('admin.aqwa.presensi.history', $u->id) }}">
            <i class="fa-solid fa-clock-rotate-left"></i> Riwayat
          </a>
        </div>
      </div>

      @if ($status['sessions']->count())
        <div style="margin-top:16px">
          <p style="font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:8px">
            Sesi hari ini
          </p>
          <div class="aq-sessions">
            @foreach ($status['sessions'] as $i => $s)
              <div class="aq-session {{ $s->is_open ? 'is-open' : '' }}">
                <span class="aq-session-no">{{ $i + 1 }}</span>
                <div class="aq-session-body">
                  <strong>{{ $s->checked_in_at->format('H:i') }} – {{ $s->checked_out_at?->format('H:i') ?? 'sekarang' }}</strong>
                  <small>{{ $s->duration ?? 'berlangsung' }} &middot; {{ $s->source_label }}</small>
                </div>
                @if ($s->is_open)
                  <span class="aq-badge aq-badge-ok">Aktif</span>
                @endif
              </div>
            @endforeach
          </div>
        </div>
      @endif
    @elseif (request('q'))
      <div class="aq-empty">
        <i class="fa-solid fa-user-slash"></i>
        <h4>Data tidak ditemukan</h4>
        <p>Tidak ada member dengan kode <strong>{{ request('q') }}</strong>.</p>
      </div>
    @else
      <div class="aq-empty">
        <i class="fa-solid fa-qrcode"></i>
        <h4>Belum ada yang dipindai</h4>
        <p>Scan QR kartu member, atau cari manual dengan nomor member / HP / email.</p>
      </div>
    @endif
  </div>
</div>

{{-- PRESENSI SESI PERSONAL TRAINER --}}
@if (isset($ptSessions) && $ptSessions->count())
  <div class="adm-card" style="margin-bottom:16px">
    <div class="adm-card-head">
      <h3>Presensi Sesi Personal Trainer</h3>
      <small>{{ $ptSessions->count() }} sesi hari ini</small>
    </div>

    <div class="aq-table-wrap">
      <table class="aq-table">
        <thead>
          <tr>
            <th>Jam</th>
            <th>Member</th>
            <th>PT</th>
            <th>Paket</th>
            <th>Status</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($ptSessions as $s)
            <tr>
              <td class="num">{{ $s->time_range_label }}</td>
              <td>
                <div class="strong">{{ $s->user?->name ?? '—' }}</div>
                <div style="font-size:11px;color:var(--muted)">{{ $s->user?->phone ?? '' }}</div>
              </td>
              <td>{{ $s->trainer?->name ?? '—' }}</td>
              <td style="font-size:11.5px">
                {{ $s->package?->package_name ?? '—' }}
                <div style="color:var(--muted)">Sesi #{{ $s->session_no }}</div>
              </td>
              <td>
                <span class="aq-badge aq-badge-{{ $s->status_badge }}">{{ $s->status_label }}</span>
                @if ($s->checked_in_at)
                  <div style="font-size:11px;color:var(--muted)">In {{ $s->checked_in_at->format('H:i') }}</div>
                @endif
                @if ($s->checked_out_at)
                  <div style="font-size:11px;color:var(--muted)">Out {{ $s->checked_out_at->format('H:i') }}</div>
                @endif
              </td>
              <td style="white-space:nowrap">
                @if ($s->status === 'scheduled')
                  <form method="POST" action="{{ route('admin.aqwa.presensi.pt.checkIn', $s->id) }}" style="display:inline">
                    @csrf
                    <button class="adm-btn adm-btn-primary adm-btn-sm" type="submit">Check-in</button>
                  </form>
                @elseif ($s->status === 'ongoing')
                  <button class="adm-btn adm-btn-primary adm-btn-sm" type="button"
                          data-modal-open="modalPtOut{{ $s->id }}">Check-out</button>
                @else
                  <span style="font-size:11.5px;color:var(--muted)">
                    Selesai{{ $s->sessions_used > 1 ? ' ('.$s->sessions_used.' sesi)' : '' }}
                  </span>
                @endif
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
@endif

{{-- RIWAYAT HARI INI --}}
<div class="adm-card">
  <div class="adm-card-head">
    <h3>Presensi hari ini</h3>
    <small>{{ $riwayat->count() }} catatan</small>
  </div>
  @if ($riwayat->count())
    <div class="aq-table-wrap">
      <table class="aq-table">
        <thead>
          <tr>
            <th>Member</th>
            <th>Check-in</th>
            <th>Check-out</th>
            <th>Durasi</th>
            <th>Sumber</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($riwayat as $row)
            <tr>
              <td class="strong">{{ $row->user?->name ?? '—' }}</td>
              <td class="num">{{ $row->checked_in_at?->format('H:i') ?? '—' }}</td>
              <td class="num">{{ $row->checked_out_at?->format('H:i') ?? '—' }}</td>
              <td class="num">{{ $row->duration ?? '—' }}</td>
              <td>
                <span class="aq-badge aq-badge-muted">{{ $row->source_label }}</span>
              </td>
              <td>
                @if ($row->user)
                  <a class="adm-btn adm-btn-ghost adm-btn-sm" href="{{ route('admin.aqwa.presensi.index', ['q' => $row->user->id]) }}">
                    Buka
                  </a>
                @endif
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @else
    <div class="aq-empty">
      <i class="fa-solid fa-calendar-xmark"></i>
      <h4>Belum ada presensi</h4>
      <p>Belum ada check-in hari ini.</p>
    </div>
  @endif
</div>

{{-- MODAL CHECK-OUT SESI PT (pilih jumlah sesi terpakai) --}}
@if (isset($ptSessions))
  @foreach ($ptSessions as $s)
    @if ($s->status === 'ongoing')
      <div class="adm-modal" id="modalPtOut{{ $s->id }}">
        <div class="adm-modal-backdrop" data-modal-close></div>
        <div class="adm-modal-panel">
          <button class="adm-modal-close" type="button" data-modal-close>&times;</button>
          <h3>Check-out sesi PT</h3>

          <p style="margin:0 0 14px;font-size:12.5px;line-height:1.6;color:var(--muted)">
            <strong>{{ $s->user?->name }}</strong> &middot; {{ $s->time_range_label }}
            &middot; {{ $s->package?->package_name }}
          </p>

          <form method="POST" action="{{ route('admin.aqwa.presensi.pt.checkOut', $s->id) }}">
            @csrf

            <div style="display:flex;flex-direction:column;gap:12px">
              <div>
                <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">
                  Jumlah sesi terpakai
                </label>
                <select name="sessions_used"
                        style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
                  @for ($i = 1; $i <= 5; $i++)
                    <option value="{{ $i }}" @selected($i === 1)>
                      {{ $i }} sesi{{ $i > 1 ? ' (latihan lebih lama)' : '' }}
                    </option>
                  @endfor
                </select>
                <p style="margin:6px 0 0;font-size:11.5px;line-height:1.6;color:var(--muted)">
                  Pilih lebih dari 1 kalau latihan berjalan melebihi durasi 1 sesi.
                  Contoh: jadwal 07.00–08.00 tapi latihan sampai 09.00 = 2 sesi.
                </p>
              </div>

              <div>
                <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">
                  Catatan PT (opsional)
                </label>
                <input type="text" name="trainer_note" placeholder="Mis. fokus latihan kaki"
                       style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
              </div>
            </div>

            <div style="margin-top:16px;display:flex;gap:8px">
              <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm">
                <i class="fa-solid fa-check"></i> Check-out
              </button>
              <button type="button" class="adm-btn adm-btn-ghost adm-btn-sm" data-modal-close>Batal</button>
            </div>
          </form>
        </div>
      </div>
    @endif
  @endforeach
@endif

@endsection

@push('scripts')
<script src="{{ asset('assets/js/jsQR.js') }}"></script>
<script>
(function () {
  'use strict';

  var video = document.getElementById('aqScannerVideo');
  var idle = document.getElementById('aqScannerIdle');
  var frame = document.getElementById('aqScannerFrame');
  var hint = document.getElementById('aqScannerHint');
  var startBtn = document.getElementById('aqScannerStart');
  var stopBtn = document.getElementById('aqScannerStop');
  var errorBox = document.getElementById('aqScannerError');
  var errorText = document.getElementById('aqScannerErrorText');

  if (!video || !startBtn) return;

  var stream = null;
  var raf = null;
  var running = false;
  var canvas = document.createElement('canvas');
  var ctx = canvas.getContext('2d', { willReadFrequently: true });
  var lastCode = '';
  var lastAt = 0;

  function showError(msg) {
    if (!errorBox) return;
    errorText.textContent = msg;
    errorBox.hidden = false;
  }

  function clearError() {
    if (!errorBox) return;
    errorBox.hidden = true;
    errorText.textContent = '';
  }

  function stop() {
    running = false;

    if (raf) { cancelAnimationFrame(raf); raf = null; }

    if (stream) {
      stream.getTracks().forEach(function (t) { t.stop(); });
      stream = null;
    }

    video.pause();
    video.srcObject = null;
    video.hidden = true;
    if (idle) idle.hidden = false;
    if (frame) frame.hidden = true;
    if (hint) hint.hidden = true;
    if (stopBtn) stopBtn.hidden = true;
    if (startBtn) startBtn.hidden = false;
  }

  function submitCode(code) {
    stop();
    window.location.href = '{{ route('admin.aqwa.presensi.index') }}?q=' + encodeURIComponent(code);
  }

  function tick() {
    if (!running) return;

    if (video.readyState === video.HAVE_ENOUGH_DATA) {
      var w = video.videoWidth;
      var h = video.videoHeight;

      if (w && h) {
        canvas.width = w;
        canvas.height = h;
        ctx.drawImage(video, 0, 0, w, h);

        var data = ctx.getImageData(0, 0, w, h);

        if (window.jsQR) {
          var found = window.jsQR(data.data, w, h, { inversionAttempts: 'dontInvert' });

          if (found && found.data) {
            var code = String(found.data).trim();
            var now = Date.now();

            // hindari submit berulang untuk kode yang sama
            if (code !== lastCode || now - lastAt > 2500) {
              lastCode = code;
              lastAt = now;
              if (hint) hint.textContent = 'QR terbaca: ' + code;
              submitCode(code);
              return;
            }
          }
        }
      }
    }

    raf = requestAnimationFrame(tick);
  }

  function start() {
    clearError();

    if (!window.jsQR) {
      showError('Pustaka pemindai QR belum termuat. Gunakan pencarian manual di bawah.');
      return;
    }

    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      showError('Perangkat ini tidak mendukung kamera. Gunakan pencarian manual di bawah.');
      return;
    }

    // Coba kamera belakang dulu (scan QR), lalu kamera apa pun.
    var attempts = [
      { video: { facingMode: 'environment' }, audio: false },
      { video: { facingMode: { ideal: 'environment' } }, audio: false },
      { video: true, audio: false }
    ];

    function tryNext(i) {
      if (i >= attempts.length) {
        showError('Tidak bisa membuka kamera. Gunakan pencarian manual di bawah.');
        stop();
        return;
      }

      navigator.mediaDevices.getUserMedia(attempts[i])
        .then(function (s) {
          stream = s;
          video.srcObject = s;
          video.hidden = false;
          if (idle) idle.hidden = true;
          if (frame) frame.hidden = false;
          if (hint) { hint.hidden = false; hint.textContent = 'Arahkan ke QR kartu member atau tiket'; }
          if (stopBtn) stopBtn.hidden = false;
          if (startBtn) startBtn.hidden = true;
          return video.play();
        })
        .then(function () {
          running = true;
          tick();
        })
        .catch(function (err) {
          if (err && (err.name === 'NotAllowedError' || err.name === 'SecurityError')) {
            // Bedakan blokir oleh server (Permissions-Policy) dari blokir oleh
            // pengguna. Kalau server memblokir, prompt izin tidak akan pernah
            // muncul sehingga menyuruh klik ikon kamera hanya menyesatkan.
            if (navigator.permissions && navigator.permissions.query) {
              navigator.permissions.query({ name: 'camera' })
                .then(function (p) {
                  if (p.state === 'denied') {
                    showError('Kamera diblokir oleh server (header Permissions-Policy), bukan oleh browser. '
                      + 'Admin server perlu mengizinkan kamera. Sementara ini gunakan pencarian manual di bawah.');
                  } else {
                    showError('Izin kamera diblokir. Klik ikon kamera di address bar dan pilih "Allow", '
                      + 'atau gunakan pencarian manual di bawah.');
                  }
                })
                .catch(function () {
                  showError('Izin kamera diblokir. Klik ikon kamera di address bar dan pilih "Allow", '
                    + 'atau gunakan pencarian manual di bawah.');
                });
            } else {
              showError('Izin kamera diblokir. Klik ikon kamera di address bar dan pilih "Allow", '
                + 'atau gunakan pencarian manual di bawah.');
            }

            stop();
            return;
          }

          tryNext(i + 1);
        });
    }

    tryNext(0);
  }

  startBtn.addEventListener('click', start);
  if (stopBtn) stopBtn.addEventListener('click', stop);

  window.addEventListener('beforeunload', stop);
})();
</script>

{{-- Lightbox foto member: klik foto di kartu hasil pencarian untuk
     melihat ukuran penuh. --}}
<div class="aq-lightbox" id="aqPhotoLightbox" role="dialog" aria-modal="true" aria-label="Foto member">
  <button type="button" class="aq-lightbox-close" id="aqPhotoClose" aria-label="Tutup">&times;</button>
  <img src="" alt="" id="aqPhotoFull">
  <p class="aq-lightbox-caption" id="aqPhotoCaption"></p>
</div>

<script>
(function () {
  var box = document.getElementById('aqPhotoLightbox');
  var img = document.getElementById('aqPhotoFull');
  var caption = document.getElementById('aqPhotoCaption');
  var closeBtn = document.getElementById('aqPhotoClose');

  if (!box || !img) return;

  function open(src, name) {
    img.src = src;
    img.alt = 'Foto ' + (name || 'member');
    caption.textContent = name || '';
    box.classList.add('is-open');
    document.body.style.overflow = 'hidden';
  }

  function close() {
    box.classList.remove('is-open');
    img.src = '';
    document.body.style.overflow = '';
  }

  document.addEventListener('click', function (e) {
    var trigger = e.target.closest('.aq-member-photo');
    if (trigger) {
      open(trigger.dataset.photoSrc, trigger.dataset.photoName);
      return;
    }

    // Klik di luar gambar atau tombol tutup.
    if (e.target === box || e.target === closeBtn) close();
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape' && box.classList.contains('is-open')) close();
  });
})();
</script>
@endpush
