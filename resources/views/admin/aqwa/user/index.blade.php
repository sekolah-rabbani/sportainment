@extends('admin.aqwa.layouts.app')

@section('title', 'Semua Akun AQWA')
@section('crumb', 'Pelanggan')
@section('heading', 'Semua Akun')

@section('content')

<div class="aq-stats aq-stats--4">
  <div class="aq-stat is-dark">
    <div class="aq-stat-label">Total akun</div>
    <div class="aq-stat-value">{{ $stats['semua'] }}</div>
  </div>
  <div class="aq-stat">
    <div class="aq-stat-label">Member aktif</div>
    <div class="aq-stat-value">{{ $stats['member'] }}</div>
  </div>
  <div class="aq-stat">
    <div class="aq-stat-label">Tanpa membership</div>
    <div class="aq-stat-value">{{ $stats['tanpa_member'] }}</div>
  </div>
  <div class="aq-stat is-yellow">
    <div class="aq-stat-label">Belum set password</div>
    <div class="aq-stat-value">{{ $stats['belum_password'] }}</div>
  </div>
</div>

<div class="adm-card">
  <div class="adm-card-head">
    <h3>Daftar Akun</h3>
    <button class="adm-btn adm-btn-primary adm-btn-sm" type="button" data-modal-open="modalAkunBaru">
      <i class="fa-solid fa-user-plus"></i> Buat akun
    </button>
  </div>

  <form method="GET" action="{{ route('admin.aqwa.user.index') }}" class="aq-filters">
    <input type="search" name="q" value="{{ $search }}" placeholder="Cari nama / email / HP / kode member">
    <select name="filter">
      <option value="semua" @selected($filter === 'semua')>Semua akun</option>
      <option value="member" @selected($filter === 'member')>Member aktif</option>
      <option value="tanpa_member" @selected($filter === 'tanpa_member')>Tanpa membership</option>
      <option value="belum_password" @selected($filter === 'belum_password')>Belum set password</option>
      <option value="pt" @selected($filter === 'pt')>Punya paket PT</option>
      <option value="demo" @selected($filter === 'demo')>Akun demo</option>
    </select>
    <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm">Cari</button>
    <a class="adm-btn adm-btn-ghost adm-btn-sm" href="{{ route('admin.aqwa.user.index') }}">Reset</a>
  </form>

  @if ($users->count())
    <div class="aq-table-wrap">
      <table class="aq-table">
        <thead>
          <tr>
            <th>Akun</th>
            <th>Kontak</th>
            <th>Kategori</th>
            <th>Membership</th>
            <th>Pesanan</th>
            <th>Status akun</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($users as $u)
            <tr>
              <td>
                <div class="strong">{{ $u->name }}</div>
                <div style="font-size:11px;color:var(--muted)">
                  {{ $u->member_code ?? 'Belum ada kode member' }}
                </div>
              </td>
              <td style="font-size:12px">
                <div>{{ $u->email }}</div>
                <div style="color:var(--muted)">{{ $u->phone ?? '-' }}</div>
              </td>
              <td>
                <span class="aq-badge aq-badge-muted">{{ $u->gender_label }}</span>
              </td>
              <td style="font-size:12px">
                @if ($u->activeMembership)
                  <div class="strong">{{ $u->activeMembership->plan?->name ?? '-' }}</div>
                  <div style="color:var(--muted)">
                    s/d {{ $u->activeMembership->ends_at?->format('d M Y') }}
                  </div>
                @else
                  <span class="aq-badge aq-badge-warn">Tidak aktif</span>
                @endif
              </td>
              <td class="num">{{ $u->orders_count }}</td>
              <td>
                @if ($u->needs_password_setup)
                  <span class="aq-badge aq-badge-warn">Belum set password</span>
                @else
                  <span class="aq-badge aq-badge-ok">Aktif</span>
                @endif
                @if ($u->is_demo)
                  <span class="aq-badge aq-badge-purple">Demo</span>
                @endif
                @if ($u->created_by_admin)
                  <div style="font-size:10.5px;color:var(--muted);margin-top:3px">
                    Dibuat {{ $u->created_by_admin }}
                  </div>
                @endif
              </td>
              <td style="white-space:nowrap">
                <a class="adm-btn adm-btn-ghost adm-btn-sm" href="{{ route('admin.aqwa.user.show', $u->id) }}">Detail</a>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>

    <div style="margin-top:14px">{{ $users->links() }}</div>
  @else
    <div class="aq-empty">
      <i class="fa-solid fa-address-book"></i>
      <h4>Tidak ada akun</h4>
      <p>Belum ada akun yang cocok dengan filter ini.</p>
    </div>
  @endif
</div>

{{-- MODAL BUAT AKUN --}}
<div class="adm-modal" id="modalAkunBaru">
  <div class="adm-modal-backdrop" data-modal-close></div>
  <div class="adm-modal-panel">
    <button class="adm-modal-close" type="button" data-modal-close>&times;</button>
    <h3>Buat akun baru</h3>

    <form method="POST" action="{{ route('admin.aqwa.user.store') }}">
      @csrf

      <div style="display:flex;flex-direction:column;gap:12px">
        <div>
          <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Nama lengkap</label>
          <input type="text" name="name" required value="{{ old('name') }}"
                 style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
        </div>

        <div>
          <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Email</label>
          <input type="email" name="email" required value="{{ old('email') }}"
                 style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
          <p style="font-size:11px;color:var(--muted);margin-top:4px">
            Tautan pengaturan password dikirim ke email ini.
          </p>
        </div>

        <div style="display:grid;grid-template-columns:1fr 1fr;gap:12px">
          <div>
            <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Nomor WhatsApp</label>
            <input type="text" name="phone" value="{{ old('phone') }}" placeholder="08xxxxxxxxxx"
                   style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
          </div>
          <div>
            <label style="display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px">Kategori</label>
            <select name="gender" required
                    style="width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
              <option value="ikhwan" @selected(old('gender') === 'ikhwan')>Laki-laki</option>
              <option value="akhwat" @selected(old('gender') === 'akhwat')>Perempuan</option>
            </select>
          </div>
        </div>

        <label style="display:flex;align-items:flex-start;gap:8px;font-size:12.5px;line-height:1.5">
          <input type="hidden" name="send_invite" value="0">
          <input type="checkbox" name="send_invite" value="1" checked style="margin-top:2px">
          <span>
            Kirim email berisi tautan pengaturan password.
            <span style="display:block;font-size:11px;color:var(--muted)">
              Kalau tidak dicentang, akun tetap dibuat tapi user belum bisa masuk sampai password diatur.
            </span>
          </span>
        </label>
      </div>

      <div style="margin-top:16px;display:flex;gap:8px">
        <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm">
          <i class="fa-solid fa-user-plus"></i> Buat akun
        </button>
        <button type="button" class="adm-btn adm-btn-ghost adm-btn-sm" data-modal-close>Batal</button>
      </div>
    </form>
  </div>
</div>

@endsection
