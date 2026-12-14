@extends('admin.aqwa.layouts.app')

@section('title', 'Notifikasi Telegram')
@section('crumb', 'Pengaturan')
@section('heading', 'Notifikasi Telegram')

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

<div style="display:grid;grid-template-columns:minmax(0,1.3fr) minmax(0,1fr);gap:16px;align-items:start" class="aq-detail-grid">

  <div>
    <div class="adm-card" style="margin-bottom:16px">
      <div class="adm-card-head">
        <h3>Bot &amp; Grup</h3>
        <span class="aq-badge {{ $settings['bot_token'] && $settings['admin_chat_id'] ? 'aq-badge-ok' : 'aq-badge-warn' }}">
          {{ $settings['bot_token'] && $settings['admin_chat_id'] ? 'Siap' : 'Belum lengkap' }}
        </span>
      </div>

      <form method="POST" action="{{ route('admin.aqwa.telegram.update') }}">
        @csrf
        @method('PUT')

        <div style="display:flex;flex-direction:column;gap:14px">

          <div>
            <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">
              Token bot
            </label>
            <input type="text" name="bot_token" value="{{ old('bot_token', $settings['bot_token']) }}"
                   placeholder="123456789:AAH..." autocomplete="off"
                   style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px;font-family:ui-monospace,SFMono-Regular,Menlo,monospace">
            <p style="font-size:11px;color:var(--muted);margin-top:5px">
              Dapat dari <strong>@BotFather</strong>. Satu bot dipakai untuk kedua grup.
            </p>
          </div>

          <div>
            <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">
              Username bot (opsional)
            </label>
            <input type="text" name="bot_username" value="{{ old('bot_username', $settings['bot_username']) }}"
                   placeholder="aqwa_notif_bot"
                   style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
          </div>

          <div>
            <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">
              Chat ID grup admin
            </label>
            <input type="text" name="admin_chat_id" value="{{ old('admin_chat_id', $settings['admin_chat_id']) }}"
                   placeholder="-1001234567890"
                   style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px;font-family:ui-monospace,SFMono-Regular,Menlo,monospace">
            <p style="font-size:11px;color:var(--muted);margin-top:5px">
              Info operasional: pendaftaran, pesanan baru, verifikasi, check-in.
            </p>
          </div>

          <div>
            <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">
              Chat ID grup developer
            </label>
            <input type="text" name="developer_chat_id" value="{{ old('developer_chat_id', $settings['developer_chat_id']) }}"
                   placeholder="-1000987654321"
                   style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px;font-family:ui-monospace,SFMono-Regular,Menlo,monospace">
            <p style="font-size:11px;color:var(--muted);margin-top:5px">
              Error aplikasi dan log teknis.
            </p>
          </div>

          <div style="border-top:1px solid var(--line);padding-top:14px;display:flex;flex-direction:column;gap:10px">
            <label style="display:flex;align-items:center;gap:10px;font-size:13px;cursor:pointer">
              <input type="checkbox" name="admin_enabled" value="1" @checked($settings['admin_enabled'])>
              <span>Kirim info operasional ke grup admin</span>
            </label>
            <label style="display:flex;align-items:center;gap:10px;font-size:13px;cursor:pointer">
              <input type="checkbox" name="developer_enabled" value="1" @checked($settings['developer_enabled'])>
              <span>Kirim log teknis ke grup developer</span>
            </label>
            <label style="display:flex;align-items:center;gap:10px;font-size:13px;cursor:pointer">
              <input type="checkbox" name="error_alerts" value="1" @checked($settings['error_alerts'])>
              <span>Kirim error aplikasi ke grup developer</span>
            </label>
          </div>

          <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm" style="justify-content:center">
            <i class="fa-solid fa-floppy-disk"></i> Simpan pengaturan
          </button>
        </div>
      </form>
    </div>

    <div class="adm-card">
      <div class="adm-card-head"><h3>Tes pengiriman</h3></div>

      <p style="font-size:12px;color:var(--muted);margin-bottom:12px">
        Simpan pengaturan dulu, lalu kirim pesan uji untuk memastikan bot sudah masuk ke grup.
      </p>

      <div style="display:flex;gap:8px;flex-wrap:wrap">
        <form method="POST" action="{{ route('admin.aqwa.telegram.test') }}" style="flex:1 1 160px">
          @csrf
          <input type="hidden" name="channel" value="admin">
          <button type="submit" class="adm-btn adm-btn-ghost adm-btn-sm" style="width:100%;justify-content:center">
            <i class="fa-solid fa-paper-plane"></i> Tes grup admin
          </button>
        </form>

        <form method="POST" action="{{ route('admin.aqwa.telegram.test') }}" style="flex:1 1 160px">
          @csrf
          <input type="hidden" name="channel" value="developer">
          <button type="submit" class="adm-btn adm-btn-ghost adm-btn-sm" style="width:100%;justify-content:center">
            <i class="fa-solid fa-paper-plane"></i> Tes grup developer
          </button>
        </form>
      </div>
    </div>
  </div>

  <div>
    <div class="adm-card" style="margin-bottom:16px">
      <div class="adm-card-head"><h3>Cara mendapatkan Chat ID</h3></div>

      <ol style="margin:0;padding-left:18px;font-size:12.5px;line-height:1.8;color:var(--ink)">
        <li>Buat bot lewat <strong>@BotFather</strong>, salin tokennya.</li>
        <li>Tambahkan bot ke grup admin &amp; grup developer.</li>
        <li>Kirim satu pesan di grup (mis. <code>/start</code>).</li>
        <li>Buka <code>https://api.telegram.org/bot&lt;TOKEN&gt;/getUpdates</code>.</li>
        <li>Cari <code>"chat":{"id":-100...}</code> — itulah Chat ID grup.</li>
        <li>Tempel ke kolom di samping, simpan, lalu kirim pesan uji.</li>
      </ol>

      <p style="font-size:11.5px;color:var(--muted);margin-top:12px">
        Chat ID grup selalu diawali tanda minus. Kalau bot belum jadi anggota grup,
        pengiriman akan gagal dengan pesan "chat not found".
      </p>
    </div>

    <div class="adm-card">
      <div class="adm-card-head">
        <h3>Statistik</h3>
        <form method="POST" action="{{ route('admin.aqwa.telegram.clear') }}" data-confirm="Hapus semua log Telegram?">
          @csrf
          @method('DELETE')
          <button type="submit" class="adm-btn adm-btn-ghost adm-btn-sm">
            <i class="fa-solid fa-trash"></i> Bersihkan
          </button>
        </form>
      </div>

      <div class="aq-member-rows" style="margin-top:0">
        <div class="aq-member-row" style="border-color:var(--line)">
          <span style="color:var(--muted)">Terkirim</span>
          <strong style="color:var(--ok)">{{ $stats['sent'] }}</strong>
        </div>
        <div class="aq-member-row" style="border-color:var(--line)">
          <span style="color:var(--muted)">Gagal</span>
          <strong style="color:var(--danger)">{{ $stats['failed'] }}</strong>
        </div>
        <div class="aq-member-row" style="border-color:var(--line)">
          <span style="color:var(--muted)">Dilewati</span>
          <strong>{{ $stats['skipped'] }}</strong>
        </div>
      </div>
    </div>
  </div>
</div>

<div class="adm-card" style="margin-top:16px">
  <div class="adm-card-head">
    <h3>Log terakhir</h3>
    <small>30 pesan terbaru</small>
  </div>

  @if ($logs->count())
    <div class="aq-table-wrap">
      <table class="aq-table">
        <thead>
          <tr>
            <th>Waktu</th>
            <th>Kanal</th>
            <th>Event</th>
            <th>Status</th>
            <th>Keterangan</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($logs as $log)
            <tr>
              <td class="num">{{ $log->created_at?->format('d M H:i') }}</td>
              <td>{{ $log->channel }}</td>
              <td><code style="font-size:11px">{{ $log->event ?? '—' }}</code></td>
              <td>
                <span class="aq-badge {{ $log->status === 'sent' ? 'aq-badge-ok' : ($log->status === 'failed' ? 'aq-badge-danger' : 'aq-badge-muted') }}">
                  {{ $log->status }}
                </span>
              </td>
              <td style="font-size:11.5px;color:var(--muted);max-width:320px">
                {{ $log->error ? \Illuminate\Support\Str::limit($log->error, 90) : '—' }}
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @else
    <div class="aq-empty" style="padding:28px">
      <i class="fa-solid fa-paper-plane"></i>
      <h4>Belum ada log</h4>
      <p>Pesan akan tercatat di sini setelah ada notifikasi yang dikirim.</p>
    </div>
  @endif
</div>

@endsection
