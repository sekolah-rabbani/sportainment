@extends('admin.aqwa.layouts.app')

@section('title', 'Log Email')
@section('crumb', 'Pengaturan')
@section('heading', 'Log Email ke Member')

@section('content')

@if ($lastFailure)
  <div class="adm-alert adm-alert-danger" style="margin-bottom:16px">
    <i class="fa-solid fa-circle-exclamation"></i>
    <span>
      <strong>Email terakhir gagal terkirim.</strong>
      Periksa konfigurasi SMTP di server (host, port, kredensial).
      <br>
      <small style="opacity:.85">{{ \Illuminate\Support\Str::limit($lastFailure->error, 220) }}</small>
    </span>
  </div>
@endif

<div class="adm-card">
  <div class="adm-card-head">
    <h3>Riwayat email notifikasi</h3>
    <small>{{ $hitung['sent'] }} terkirim &middot; {{ $hitung['failed'] }} gagal</small>
  </div>

  <p style="font-size:12px;line-height:1.6;color:var(--muted);margin:0 0 14px">
    Semua email yang dipicu tindakan admin (verifikasi, pembatalan, penolakan,
    perpanjangan, persetujuan relasi NIK) tercatat di sini. Kalau ada yang
    gagal, perbaiki SMTP lalu klik <strong>Kirim ulang</strong>.
  </p>

  <form method="GET" action="{{ route('admin.aqwa.email.index') }}" style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px">
    <input type="text" name="q" value="{{ $keyword }}" placeholder="Cari email, subjek, atau template"
           style="flex:1 1 240px;padding:10px 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
    <select name="status" style="padding:10px 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
      <option value="all" @selected($status === 'all')>Semua status ({{ $hitung['all'] }})</option>
      <option value="sent" @selected($status === 'sent')>Terkirim ({{ $hitung['sent'] }})</option>
      <option value="failed" @selected($status === 'failed')>Gagal ({{ $hitung['failed'] }})</option>
      <option value="queued" @selected($status === 'queued')>Menunggu ({{ $hitung['queued'] }})</option>
    </select>
    <button type="submit" class="adm-btn adm-btn-ghost adm-btn-sm">Cari</button>
    @if ($keyword !== '' || $status !== 'all')
      <a href="{{ route('admin.aqwa.email.index') }}" class="adm-btn adm-btn-ghost adm-btn-sm">Reset</a>
    @endif
  </form>

  @if ($logs->count())
    <div class="aq-table-wrap">
      <table class="aq-table">
        <thead>
          <tr>
            <th>Waktu</th>
            <th>Penerima</th>
            <th>Subjek</th>
            <th>Template</th>
            <th>Status</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($logs as $log)
            <tr>
              <td class="num" style="font-size:11.5px">
                {{ $log->created_at?->translatedFormat('d M Y') }}
                <div style="color:var(--muted)">{{ $log->created_at?->format('H:i') }}</div>
              </td>
              <td style="font-size:11.5px">{{ $log->to_email }}</td>
              <td style="font-size:11.5px">
                {{ $log->subject }}
                @if ($log->error)
                  <div style="color:var(--danger);font-size:10.5px;margin-top:3px">
                    {{ \Illuminate\Support\Str::limit($log->error, 90) }}
                  </div>
                @endif
              </td>
              <td><code style="font-size:10.5px">{{ $log->template ?? '-' }}</code></td>
              <td>
                <span class="aq-badge {{ $log->status === 'sent' ? 'aq-badge-ok' : ($log->status === 'failed' ? 'aq-badge-danger' : 'aq-badge-muted') }}">
                  {{ $log->status === 'sent' ? 'Terkirim' : ($log->status === 'failed' ? 'Gagal' : 'Menunggu') }}
                </span>
              </td>
              <td>
                @if ($log->status === 'failed' && $log->user_id)
                  <form method="POST" action="{{ route('admin.aqwa.email.retry', $log->id) }}"
                        data-confirm="Kirim ulang email ini ke {{ $log->to_email }}?">
                    @csrf
                    <button type="submit" class="adm-btn adm-btn-ghost adm-btn-sm">
                      <i class="fa-solid fa-rotate-right"></i> Kirim ulang
                    </button>
                  </form>
                @endif
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>

    <div style="margin-top:14px">{{ $logs->links() }}</div>
  @else
    <div class="aq-empty" style="padding:28px">
      <i class="fa-solid fa-envelope"></i>
      <h4>Belum ada email</h4>
      <p>Email muncul di sini setelah admin melakukan tindakan pada akun member.</p>
    </div>
  @endif
</div>

@endsection
