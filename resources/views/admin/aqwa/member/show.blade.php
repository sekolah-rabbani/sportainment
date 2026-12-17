@extends('admin.aqwa.layouts.app')

@section('title', 'Member — ' . $user->name)
@section('crumb', 'Member')
@section('heading', 'Detail Member')

@section('content')

<div class="aq-stats">
  <div class="aq-stat is-dark">
    <div class="aq-stat-label">Total kunjungan</div>
    <div class="aq-stat-value">{{ number_format($statistik['total_kunjungan'], 0, ',', '.') }}</div>
  </div>
  <div class="aq-stat is-yellow">
    <div class="aq-stat-label">Total belanja</div>
    <div class="aq-stat-value">Rp {{ number_format($statistik['total_belanja'], 0, ',', '.') }}</div>
  </div>
  <div class="aq-stat">
    <div class="aq-stat-label">Total pesanan</div>
    <div class="aq-stat-value">{{ number_format($statistik['total_order'], 0, ',', '.') }}</div>
  </div>
</div>

<div style="display:grid;grid-template-columns:minmax(0,1.5fr) minmax(0,1fr);gap:16px;align-items:start" class="aq-detail-grid">

  <div>
    {{-- PROFIL --}}
    <div class="adm-card" style="margin-bottom:16px">
      <div class="adm-card-head">
        <h3>{{ $user->name }}</h3>
        <a class="adm-btn adm-btn-ghost adm-btn-sm" href="{{ route('admin.aqwa.member.index') }}">
          <i class="fa-solid fa-arrow-left"></i> Kembali
        </a>
      </div>

      <form method="POST" action="{{ route('admin.aqwa.member.update', $user->id) }}">
        @csrf
        @method('PUT')

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
          <div style="grid-column:1/-1">
            <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Nama</label>
            <input type="text" name="name" value="{{ old('name', $user->name) }}" required
                   style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
          </div>

          <div>
            <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Email</label>
            <input type="email" name="email" value="{{ old('email', $user->email) }}" required
                   style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
          </div>

          <div>
            <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Nomor HP</label>
            <input type="text" name="phone" value="{{ old('phone', $user->phone) }}"
                   style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
          </div>

          <div>
            <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Kategori</label>
            <select name="gender"
                    style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
              <option value="">—</option>
              <option value="ikhwan" @selected($user->gender === 'ikhwan')>Laki-laki</option>
              <option value="akhwat" @selected($user->gender === 'akhwat')>Perempuan</option>
            </select>
          </div>

          <div>
            <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Tanggal lahir</label>
            <input type="date" name="birth_date" value="{{ old('birth_date', $user->birth_date?->toDateString()) }}"
                   style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
          </div>

          <div style="grid-column:1/-1">
            <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Alamat</label>
            <textarea name="address" rows="2"
                      style="width:100%;padding:10px 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px;resize:vertical">{{ old('address', $user->address) }}</textarea>
          </div>

          <div>
            <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Kontak darurat</label>
            <input type="text" name="emergency_name" value="{{ old('emergency_name', $user->emergency_name) }}" placeholder="Nama"
                   style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
          </div>

          <div>
            <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Hubungan</label>
            <input type="text" name="emergency_relation" value="{{ old('emergency_relation', $user->emergency_relation) }}" placeholder="Mis. Istri"
                   style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
          </div>

          <div style="grid-column:1/-1">
            <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Telepon darurat</label>
            <input type="text" name="emergency_phone" value="{{ old('emergency_phone', $user->emergency_phone) }}"
                   style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
          </div>
        </div>

        <div style="margin-top:14px;display:flex;gap:8px">
          <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm">
            <i class="fa-solid fa-floppy-disk"></i> Simpan
          </button>
        </div>
      </form>
    </div>

    {{-- DATA KARYAWAN + RIWAYAT KPK --}}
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

        <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:10px">
          <a href="{{ route('admin.aqwa.employee.index', ['q' => $employeeLink->nik]) }}"
             class="adm-btn adm-btn-ghost adm-btn-sm">
            <i class="fa-solid fa-id-card"></i> Kelola relasi NIK
          </a>
          @if ($memberships->count())
            <a href="{{ route('admin.aqwa.membership.show', $memberships->first()->id) }}"
               class="adm-btn adm-btn-primary adm-btn-sm">
              <i class="fa-solid fa-rotate"></i> Perpanjang
            </a>
          @endif
        </div>
      </div>

      {{-- RIWAYAT TAGIHAN KPK --}}
      <div class="adm-card" style="margin-bottom:16px">
        <div class="adm-card-head">
          <h3>Riwayat tagihan KPK</h3>
          <small>{{ $kpkOrders->count() }} pesanan</small>
        </div>

        @if ($kpkOrders->count())
          <div class="aq-table-wrap">
            <table class="aq-table">
              <thead>
                <tr>
                  <th>Periode</th>
                  <th>Referensi</th>
                  <th>Paket</th>
                  <th>Nilai</th>
                  <th>Status</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($kpkOrders as $o)
                  <tr>
                    <td class="num">{{ $o->kpk_period ?? '—' }}</td>
                    <td>
                      <a href="{{ route('admin.aqwa.order.show', $o->id) }}" style="text-decoration:underline;font-size:11.5px">
                        {{ $o->reference }}
                      </a>
                    </td>
                    <td>{{ $o->plan?->name ?? '—' }}</td>
                    <td class="num">Rp {{ number_format($o->total, 0, ',', '.') }}</td>
                    <td>
                      <span class="aq-badge {{ $o->status === 'paid' ? 'aq-badge-ok' : ($o->status === 'failed' ? 'aq-badge-danger' : 'aq-badge-warn') }}">
                        {{ $o->status_label }}
                      </span>
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        @else
          <p style="font-size:12px;color:var(--muted);margin:0">
            Belum ada tagihan KPK untuk akun ini.
          </p>
        @endif
      </div>
    @endif

    {{-- MEMBERSHIP --}}
    <div class="adm-card" style="margin-bottom:16px">
      <div class="adm-card-head">
        <h3>Membership</h3>
        <small>{{ $memberships->count() }} data</small>
      </div>

      @if ($memberships->count())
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
              @foreach ($memberships as $m)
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
      @else
        <div class="aq-empty">
          <i class="fa-solid fa-id-card"></i>
          <h4>Belum ada membership</h4>
          <p>Member ini belum pernah membeli paket.</p>
        </div>
      @endif
    </div>

    {{-- PRESENSI --}}
    <div class="adm-card">
      <div class="adm-card-head">
        <h3>Presensi terakhir</h3>
        <a class="adm-btn adm-btn-ghost adm-btn-sm" href="{{ route('admin.aqwa.presensi.history', $user->id) }}">
          Semua riwayat
        </a>
      </div>

      @if ($attendances->count())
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
              @foreach ($attendances as $row)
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
  </div>

  <div>
    {{-- STATUS HARI INI --}}
    <div class="adm-card" style="margin-bottom:16px">
      <div class="adm-card-head"><h3>Status hari ini</h3></div>

      <div class="aq-member-rows" style="margin-top:0">
        <div class="aq-member-row" style="border-color:var(--line)">
          <span style="color:var(--muted)">Akses</span>
          <strong>
            <span class="aq-badge {{ $status['access']['ok'] ? 'aq-badge-ok' : 'aq-badge-danger' }}">
              {{ $status['access']['ok'] ? 'Boleh masuk' : 'Tidak boleh' }}
            </span>
          </strong>
        </div>
        <div class="aq-member-row" style="border-color:var(--line)">
          <span style="color:var(--muted)">Sesi hari ini</span>
          <strong>{{ $status['sessions']->count() }}x</strong>
        </div>
        @if (! $status['access']['ok'])
          <div class="aq-member-row" style="border-color:var(--line)">
            <span style="color:var(--muted)">Alasan</span>
            <strong style="font-weight:600;font-size:11.5px">{{ $status['access']['reason'] }}</strong>
          </div>
        @endif
      </div>

      <div style="margin-top:14px">
        <a class="adm-btn adm-btn-primary adm-btn-sm" style="width:100%;justify-content:center"
           href="{{ route('admin.aqwa.presensi.index', ['q' => $user->id]) }}">
          <i class="fa-solid fa-qrcode"></i> Buka di presensi
        </a>
      </div>
    </div>

    {{-- FOTO MEMBER --}}
    <div class="adm-card" style="margin-bottom:16px">
      <div class="adm-card-head">
        <h3>Foto member</h3>
        @if ($user->hasMemberPhoto())
          <span class="aq-badge aq-badge-ok">Sudah ada</span>
        @else
          <span class="aq-badge aq-badge-warn">Belum</span>
        @endif
      </div>

      @if ($user->hasMemberPhoto())
        <img src="{{ route('admin.aqwa.member.image.photo', $user->id) }}" alt="Foto {{ $user->name }}"
             style="width:100%;max-width:220px;border-radius:10px;border:1px solid var(--line)">
        <p style="font-size:11px;color:var(--muted);margin-top:8px">
          Diambil {{ $user->member_photo_at?->translatedFormat('d F Y H:i') ?? '—' }}
        </p>
      @else
        <p style="font-size:12px;color:var(--muted);margin-bottom:12px">
          Ambil foto member saat kunjungan pertama. Foto ini wajib sebelum presensi bisa dilakukan.
        </p>
      @endif

      {{-- Kamera --}}
      <div class="aq-cam" id="aqCam" hidden>
        <video id="aqCamVideo" playsinline muted></video>
        <div class="aq-cam-guide">
          <div class="aq-cam-oval"></div>
          <p class="aq-cam-hint">Posisikan wajah di dalam oval, menghadap kamera</p>
        </div>
      </div>

      <div class="adm-alert adm-alert-danger" id="aqCamError" hidden style="margin-top:10px">
        <i class="fa-solid fa-circle-exclamation"></i>
        <span id="aqCamErrorText"></span>
      </div>

      <div style="display:flex;gap:8px;flex-wrap:wrap;margin-top:12px">
        <button type="button" class="adm-btn adm-btn-primary adm-btn-sm" id="aqCamStart">
          <i class="fa-solid fa-camera"></i> Buka kamera
        </button>
        <button type="button" class="adm-btn adm-btn-primary adm-btn-sm" id="aqCamCapture" hidden>
          <i class="fa-solid fa-circle-dot"></i> Ambil foto
        </button>
        <button type="button" class="adm-btn adm-btn-ghost adm-btn-sm" id="aqCamStop" hidden>
          <i class="fa-solid fa-xmark"></i> Tutup kamera
        </button>
      </div>

      <form method="POST" action="{{ route('admin.aqwa.member.photo', $user->id) }}" id="aqPhotoForm" enctype="multipart/form-data" style="margin-top:12px">
        @csrf
        <input type="hidden" name="photo" id="aqPhotoInput">

        <div class="aq-upload-alt">
          <span class="aq-upload-or">atau</span>

          <label class="aq-upload-label" for="aqPhotoFile">
            <i class="fa-solid fa-upload"></i> Upload foto dari perangkat
          </label>
          <input type="file" name="photo_file" id="aqPhotoFile" accept="image/*" style="display:none">

          <p class="aq-upload-name" id="aqPhotoFileName" hidden></p>

          <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm" id="aqPhotoSubmit" style="width:100%;justify-content:center;margin-top:8px" hidden>
            <i class="fa-solid fa-floppy-disk"></i> Simpan foto
          </button>
        </div>
      </form>

      @if ($user->hasMemberPhoto())
        <form method="POST" action="{{ route('admin.aqwa.member.photo.delete', $user->id) }}" style="margin-top:10px"
              data-confirm="Hapus foto member? Presensi akan diblokir sampai foto diambil ulang.">
          @csrf
          @method('DELETE')
          <button type="submit" class="adm-btn adm-btn-ghost adm-btn-sm" style="width:100%;justify-content:center;color:var(--danger)">
            <i class="fa-solid fa-trash"></i> Hapus foto
          </button>
        </form>
      @endif
    </div>

    {{-- TANDA TANGAN --}}
    <div class="adm-card" style="margin-bottom:16px">
      <div class="adm-card-head">
        <h3>Tanda tangan</h3>
        @if ($user->hasSignature())
          <span class="aq-badge aq-badge-ok">Sudah ada</span>
        @else
          <span class="aq-badge aq-badge-warn">Belum</span>
        @endif
      </div>

      @if ($user->hasSignature())
        <div style="background:#fff;border:1px solid var(--line);border-radius:10px;padding:10px;text-align:center">
          <img src="{{ route('admin.aqwa.member.image.signature', $user->id) }}" alt="Tanda tangan {{ $user->name }}"
               style="max-width:100%;height:auto;max-height:120px">
        </div>
        <p style="font-size:11px;color:var(--muted);margin-top:8px">
          Ditandatangani {{ $user->signature_signed_at?->translatedFormat('d F Y H:i') ?? '—' }}
        </p>

        <form method="POST" action="{{ route('admin.aqwa.member.signature.delete', $user->id) }}" style="margin-top:10px"
              data-confirm="Hapus tanda tangan? Member perlu tanda tangan ulang.">
          @csrf
          @method('DELETE')
          <button type="submit" class="adm-btn adm-btn-ghost adm-btn-sm" style="width:100%;justify-content:center;color:var(--danger)">
            <i class="fa-solid fa-trash"></i> Hapus tanda tangan
          </button>
        </form>
      @else
        <p style="font-size:12px;color:var(--muted);margin-bottom:12px">
          Member belum tanda tangan. Bisa dilakukan sendiri oleh member di aplikasi AQWA
          (menu <strong>Dokumen</strong>), atau langsung di sini oleh admin.
        </p>

        <form method="POST" action="{{ route('admin.aqwa.member.signature', $user->id) }}" id="aqSignForm">
          @csrf
          <input type="hidden" name="signature" id="aqSignInput">

          <div style="position:relative;border:1px dashed var(--line-strong);border-radius:12px;background:#fff;overflow:hidden">
            <canvas id="aqSignCanvas" style="display:block;width:100%;height:170px;touch-action:none;cursor:crosshair"></canvas>
            <span id="aqSignPlaceholder"
                  style="position:absolute;inset:0;display:grid;place-items:center;font-size:12px;color:var(--muted);pointer-events:none">
              Coret tanda tangan di sini
            </span>
          </div>

          <div style="display:flex;gap:8px;margin-top:10px">
            <button type="button" class="adm-btn adm-btn-ghost adm-btn-sm" id="aqSignClear" style="flex:1 1 auto;justify-content:center">
              <i class="fa-solid fa-eraser"></i> Hapus coretan
            </button>
            <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm" id="aqSignSubmit" style="flex:1 1 auto;justify-content:center" disabled>
              <i class="fa-solid fa-check"></i> Simpan tanda tangan
            </button>
          </div>

          <p style="font-size:11px;color:var(--muted);margin-top:8px">
            Tanda tangan ini tersimpan atas nama member dan dipakai di surat pernyataan.
          </p>
        </form>
      @endif
    </div>

    {{-- STATUS DOKUMEN --}}
    <div class="adm-card" style="margin-bottom:16px">
      <div class="adm-card-head">
        <h3>Kelengkapan dokumen</h3>
        @if ($user->hasCompleteDocuments())
          <span class="aq-badge aq-badge-ok">Lengkap</span>
        @else
          <span class="aq-badge aq-badge-danger">Belum lengkap</span>
        @endif
      </div>

      <div class="aq-member-rows" style="margin-top:0">
        <div class="aq-member-row" style="border-color:var(--line)">
          <span style="color:var(--muted)">Tanda tangan</span>
          <strong>
            @if ($user->hasSignature())
              <span class="aq-badge aq-badge-ok">Ada</span>
            @else
              <span class="aq-badge aq-badge-danger">Belum</span>
            @endif
          </strong>
        </div>
        <div class="aq-member-row" style="border-color:var(--line)">
          <span style="color:var(--muted)">Foto member</span>
          <strong>
            @if ($user->hasMemberPhoto())
              <span class="aq-badge aq-badge-ok">Ada</span>
            @else
              <span class="aq-badge aq-badge-danger">Belum</span>
            @endif
          </strong>
        </div>
        <div class="aq-member-row" style="border-color:var(--line)">
          <span style="color:var(--muted)">Presensi</span>
          <strong>
            @if ($user->hasCompleteDocuments())
              <span class="aq-badge aq-badge-ok">Boleh</span>
            @else
              <span class="aq-badge aq-badge-danger">Diblokir</span>
            @endif
          </strong>
        </div>
      </div>
    </div>

    {{-- DOKUMEN KEANGGOTAAN --}}
    <div class="adm-card" style="margin-bottom:16px">
      <div class="adm-card-head">
        <h3>Dokumen keanggotaan</h3>
        <small>{{ $documents->count() }} lampiran</small>
      </div>

      @if ($documents->count())
        <div style="display:flex;flex-direction:column;gap:10px">
          @foreach ($documents as $doc)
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
                <span class="aq-badge {{ $doc->is_visit ? 'aq-badge-yellow' : 'aq-badge-ok' }}">
                  {{ $doc->is_visit ? 'Visit' : 'Member' }}
                </span>
              </div>

              <div style="margin-top:8px;display:flex;flex-wrap:wrap;gap:4px 14px;font-size:11.5px;color:var(--muted)">
                <span>ID: <strong style="color:var(--ink)">{{ $doc->member_code_label }}</strong></span>
                <span>Dibayar: <strong style="color:var(--ink)">Rp {{ number_format((int) $doc->amount, 0, ',', '.') }}</strong></span>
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
      @else
        <div class="aq-empty" style="padding:24px">
          <i class="fa-solid fa-file-lines"></i>
          <h4>Belum ada dokumen</h4>
          <p>Lampiran dibuat otomatis setelah pembayaran diverifikasi.</p>
        </div>
      @endif
    </div>

    {{-- RESET PASSWORD --}}
    <div class="adm-card" style="margin-bottom:16px">
      <div class="adm-card-head"><h3>Reset password</h3></div>

      <form method="POST" action="{{ route('admin.aqwa.member.resetPassword', $user->id) }}"
            data-confirm="Reset password member ini?">
        @csrf
        @method('PUT')

        <div style="display:flex;flex-direction:column;gap:12px">
          <div>
            <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Password baru</label>
            <input type="password" name="password" required minlength="8"
                   style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
          </div>

          <div>
            <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Konfirmasi</label>
            <input type="password" name="password_confirmation" required minlength="8"
                   style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
          </div>

          <button type="submit" class="adm-btn adm-btn-ghost adm-btn-sm" style="justify-content:center">
            <i class="fa-solid fa-key"></i> Reset password
          </button>
        </div>
      </form>
    </div>

    {{-- HAPUS --}}
    <div class="adm-card">
      <div class="adm-card-head"><h3>Hapus member</h3></div>

      <p style="font-size:12px;color:var(--muted);margin-bottom:12px">
        Menghapus member juga menghapus membership, pesanan, dan presensinya. Tindakan ini tidak bisa dibatalkan.
      </p>

      <form method="POST" action="{{ route('admin.aqwa.member.destroy', $user->id) }}"
            data-confirm="Hapus member {{ $user->name }}? Tindakan ini tidak bisa dibatalkan.">
        @csrf
        @method('DELETE')

        <button type="submit" class="adm-btn adm-btn-ghost adm-btn-sm" style="width:100%;justify-content:center;color:var(--danger)">
          <i class="fa-solid fa-trash"></i> Hapus member
        </button>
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

  /* Kamera foto member */
  .aq-cam {
    position: relative;
    margin-top: 12px;
    border-radius: 14px;
    overflow: hidden;
    background: #0b0b16;
    aspect-ratio: 3 / 4;
    max-width: 320px;
  }  .aq-cam[hidden] { display: none !important; }
  .aq-cam video {
    width: 100%; height: 100%;
    object-fit: cover;
    display: block;
  }
  .aq-cam-guide {
    position: absolute;
    inset: 0;
    pointer-events: none;
  }
  .aq-cam-oval {
    position: absolute;
    left: 50%; top: 46%;
    width: 62%; aspect-ratio: 3 / 4;
    transform: translate(-50%, -50%);
    border: 3px solid rgba(253, 207, 10, .95);
    border-radius: 50%;
    box-shadow: 0 0 0 9999px rgba(6, 6, 16, .45);
  }
  .aq-cam-hint {
    position: absolute;
    left: 0; right: 0; bottom: 12px;
    text-align: center;
    font-size: 11.5px;
    font-weight: 600;
    color: #fff;
    text-shadow: 0 1px 8px rgba(0, 0, 0, .85);
    padding: 0 12px;
  }

  /* Alternatif upload file */
  .aq-upload-alt {
    margin-top: 14px;
    padding-top: 14px;
    border-top: 1px dashed var(--line-strong);
  }
  .aq-upload-or {
    display: block;
    text-align: center;
    font-size: 10.5px;
    font-weight: 800;
    letter-spacing: .12em;
    text-transform: uppercase;
    color: var(--muted);
    margin-bottom: 10px;
  }
  .aq-upload-label {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    width: 100%;
    min-height: 40px;
    padding: 0 14px;
    border: 1px dashed var(--line-strong);
    border-radius: 10px;
    background: #fff;
    font-size: 12.5px;
    font-weight: 700;
    color: var(--ink);
    cursor: pointer;
    transition: border-color .2s ease, background-color .2s ease;
  }
  .aq-upload-label:hover {
    border-color: var(--aq-yellow);
    background: #fffdf2;
  }
  .aq-upload-name {
    margin: 8px 0 0;
    font-size: 11.5px;
    color: var(--muted);
    text-align: center;
    word-break: break-all;
  }
  .aq-upload-name[hidden] { display: none !important; }
</style>
@endpush

@push('scripts')
<script>
(function () {
  'use strict';

  var wrap = document.getElementById('aqCam');
  var video = document.getElementById('aqCamVideo');
  var startBtn = document.getElementById('aqCamStart');
  var captureBtn = document.getElementById('aqCamCapture');
  var stopBtn = document.getElementById('aqCamStop');
  var errorBox = document.getElementById('aqCamError');
  var errorText = document.getElementById('aqCamErrorText');
  var form = document.getElementById('aqPhotoForm');
  var input = document.getElementById('aqPhotoInput');
  var fileInput = document.getElementById('aqPhotoFile');
  var fileName = document.getElementById('aqPhotoFileName');
  var submitBtn = document.getElementById('aqPhotoSubmit');

  if (!wrap || !video || !startBtn) return;

  var stream = null;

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
    if (stream) {
      stream.getTracks().forEach(function (t) { t.stop(); });
      stream = null;
    }
    video.pause();
    video.srcObject = null;
    wrap.hidden = true;
    if (startBtn) startBtn.hidden = false;
    if (captureBtn) captureBtn.hidden = true;
    if (stopBtn) stopBtn.hidden = true;
  }

  function start() {
    clearError();

    if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
      showError('Perangkat ini tidak mendukung kamera. Gunakan upload file.');
      return;
    }

    // Coba kamera depan dulu (foto member), lalu kamera apa pun.
    var attempts = [
      { video: { facingMode: 'user', width: { ideal: 720 }, height: { ideal: 960 } }, audio: false },
      { video: { width: { ideal: 720 }, height: { ideal: 960 } }, audio: false },
      { video: true, audio: false }
    ];

    function tryNext(i) {
      if (i >= attempts.length) {
        showError('Tidak bisa membuka kamera. Gunakan upload file di bawah.');
        stop();
        return;
      }

      navigator.mediaDevices.getUserMedia(attempts[i])
        .then(function (s) {
          stream = s;
          video.srcObject = s;
          wrap.hidden = false;
          if (startBtn) startBtn.hidden = true;
          if (captureBtn) captureBtn.hidden = false;
          if (stopBtn) stopBtn.hidden = false;
          return video.play();
        })
        .catch(function (err) {
          // Izin ditolak: jangan coba kamera lain, langsung beri tahu.
          if (err && (err.name === 'NotAllowedError' || err.name === 'SecurityError')) {
            // Bedakan blokir oleh server (Permissions-Policy) dari blokir oleh
            // pengguna. Kalau server memblokir, prompt izin tidak akan pernah
            // muncul sehingga menyuruh klik ikon kamera hanya menyesatkan.
            if (navigator.permissions && navigator.permissions.query) {
              navigator.permissions.query({ name: 'camera' })
                .then(function (p) {
                  if (p.state === 'denied') {
                    showError('Kamera diblokir oleh server (header Permissions-Policy), bukan oleh browser. '
                      + 'Admin server perlu mengizinkan kamera. Sementara ini gunakan upload file di bawah.');
                  } else {
                    showError('Izin kamera diblokir. Klik ikon kamera di address bar dan pilih "Allow", '
                      + 'atau gunakan upload file di bawah.');
                  }
                })
                .catch(function () {
                  showError('Izin kamera diblokir. Klik ikon kamera di address bar dan pilih "Allow", '
                    + 'atau gunakan upload file di bawah.');
                });
            } else {
              showError('Izin kamera diblokir. Klik ikon kamera di address bar dan pilih "Allow", '
                + 'atau gunakan upload file di bawah.');
            }

            stop();
            return;
          }

          tryNext(i + 1);
        });
    }

    tryNext(0);
  }

  function capture() {
    if (!video.videoWidth) return;

    var canvas = document.createElement('canvas');
    canvas.width = video.videoWidth;
    canvas.height = video.videoHeight;
    canvas.getContext('2d').drawImage(video, 0, 0);

    input.value = canvas.toDataURL('image/jpeg', 0.9);
    stop();
    form.submit();
  }

  startBtn.addEventListener('click', start);
  if (captureBtn) captureBtn.addEventListener('click', capture);
  if (stopBtn) stopBtn.addEventListener('click', stop);
  window.addEventListener('beforeunload', stop);

  // Upload dari perangkat (alternatif kamera).
  if (fileInput) {
    fileInput.addEventListener('change', function () {
      var f = fileInput.files && fileInput.files[0];

      if (!f) {
        if (fileName) fileName.hidden = true;
        if (submitBtn) submitBtn.hidden = true;
        return;
      }

      // Data URL kamera tidak dipakai kalau user memilih file.
      if (input) input.value = '';

      if (fileName) {
        fileName.hidden = false;
        fileName.textContent = f.name + ' (' + Math.round(f.size / 1024) + ' KB)';
      }

      if (submitBtn) submitBtn.hidden = false;
    });
  }
})();

// Tanda tangan langsung dari halaman admin.
(function () {
  var canvas = document.getElementById('aqSignCanvas');
  if (!canvas) return;

  var form = document.getElementById('aqSignForm');
  var input = document.getElementById('aqSignInput');
  var placeholder = document.getElementById('aqSignPlaceholder');
  var clearBtn = document.getElementById('aqSignClear');
  var submitBtn = document.getElementById('aqSignSubmit');

  var ctx = canvas.getContext('2d');
  var drawing = false;
  var hasInk = false;
  var last = null;

  function resize() {
    var ratio = window.devicePixelRatio || 1;
    var rect = canvas.getBoundingClientRect();

    canvas.width = Math.round(rect.width * ratio);
    canvas.height = Math.round(rect.height * ratio);

    ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
    ctx.lineWidth = 4.2;
    ctx.lineCap = 'round';
    ctx.lineJoin = 'round';
    ctx.strokeStyle = '#111030';
  }

  function pos(e) {
    var rect = canvas.getBoundingClientRect();
    var t = e.touches ? e.touches[0] : e;
    return { x: t.clientX - rect.left, y: t.clientY - rect.top };
  }

  function start(e) {
    e.preventDefault();
    drawing = true;
    last = pos(e);
  }

  function move(e) {
    if (!drawing) return;
    e.preventDefault();

    var p = pos(e);
    ctx.beginPath();
    ctx.moveTo(last.x, last.y);
    ctx.lineTo(p.x, p.y);
    ctx.stroke();
    last = p;

    if (!hasInk) {
      hasInk = true;
      if (placeholder) placeholder.hidden = true;
      if (submitBtn) submitBtn.disabled = false;
    }
  }

  function end() {
    if (!drawing) return;
    drawing = false;
    last = null;
  }

  canvas.addEventListener('mousedown', start);
  canvas.addEventListener('mousemove', move);
  window.addEventListener('mouseup', end);

  canvas.addEventListener('touchstart', start, { passive: false });
  canvas.addEventListener('touchmove', move, { passive: false });
  canvas.addEventListener('touchend', end);

  if (clearBtn) {
    clearBtn.addEventListener('click', function () {
      ctx.clearRect(0, 0, canvas.width, canvas.height);
      hasInk = false;
      if (placeholder) placeholder.hidden = false;
      if (submitBtn) submitBtn.disabled = true;
    });
  }

  if (form) {
    form.addEventListener('submit', function (e) {
      if (!hasInk) {
        e.preventDefault();
        return;
      }
      input.value = canvas.toDataURL('image/png');
    });
  }

  window.addEventListener('resize', function () {
    var snapshot = hasInk ? canvas.toDataURL('image/png') : null;
    resize();
    if (snapshot) {
      var img = new Image();
      img.onload = function () {
        ctx.drawImage(img, 0, 0, canvas.width / (window.devicePixelRatio || 1), canvas.height / (window.devicePixelRatio || 1));
      };
      img.src = snapshot;
    }
  });

  resize();
})();
</script>
@endpush
