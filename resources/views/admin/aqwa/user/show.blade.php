@extends('admin.aqwa.layouts.app')

@section('title', 'Detail Akun — '.$user->name)
@section('crumb', 'Semua Akun')
@section('heading', $user->name)

@section('content')

@php
  $labelStyle = 'display:block;font-size:11px;font-weight:800;letter-spacing:.1em;text-transform:uppercase;color:var(--muted);margin-bottom:6px';
  $inputStyle = 'width:100%;height:40px;padding:0 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px';
@endphp

{{-- RINGKASAN AKUN --}}
<div class="adm-card" style="margin-bottom:16px">
  <div style="display:flex;gap:16px;flex-wrap:wrap;align-items:flex-start">
    <div style="flex:1;min-width:240px">
      <h3 style="margin:0 0 6px">{{ $user->name }}</h3>
      <p style="margin:0 0 10px;font-size:12.5px;color:var(--muted)">
        {{ $user->email }}
        @if ($user->phone)
          &middot; {{ $user->phone }}
        @endif
        &middot; {{ $user->gender_label }}
      </p>

      <div style="display:flex;gap:8px;flex-wrap:wrap">
        @if ($user->needs_password_setup)
          <span class="aq-badge aq-badge-warn">Belum set password</span>
        @else
          <span class="aq-badge aq-badge-ok">Password aktif</span>
        @endif
        @if ($user->is_demo)
          <span class="aq-badge aq-badge-purple">Akun Demo</span>
        @endif
        @if ($user->member_code)
          <span class="aq-badge aq-badge-muted">{{ $user->member_code }}</span>
        @endif
        @if ($user->created_by_admin)
          <span class="aq-badge aq-badge-muted">Dibuat {{ $user->created_by_admin }}</span>
        @endif
      </div>

      @if ($user->invite_sent_at)
        <p style="margin:10px 0 0;font-size:11.5px;color:var(--muted)">
          Tautan atur password terakhir dikirim {{ $user->invite_sent_at->translatedFormat('d M Y, H:i') }}.
        </p>
      @endif
    </div>

    <div style="flex:0 0 auto;display:flex;gap:8px;flex-wrap:wrap">
      <a class="adm-btn adm-btn-ghost adm-btn-sm" href="{{ route('admin.aqwa.user.index') }}">Kembali</a>
      <a class="adm-btn adm-btn-ghost adm-btn-sm" href="{{ route('admin.aqwa.member.show', $user->id) }}">Lihat sebagai member</a>
    </div>
  </div>
</div>

{{-- AKSI AKUN --}}
<div class="adm-card" style="margin-bottom:16px">
  <div class="adm-card-head">
    <h3>Kelola akun</h3>
  </div>

  <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(280px,1fr));gap:16px">
    {{-- Kirim ulang undangan --}}
    <div style="padding:14px;border-radius:12px;background:rgba(39,58,87,.04)">
      <p style="margin:0 0 4px;font-size:13px;font-weight:700">Kirim ulang tautan password</p>
      <p style="margin:0 0 12px;font-size:11.5px;line-height:1.6;color:var(--muted)">
        Kirim email baru berisi tautan atur password ke {{ $user->email }}.
      </p>
      <form method="POST" action="{{ route('admin.aqwa.user.resendInvite', $user->id) }}">
        @csrf
        <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm">
          <i class="fa-solid fa-paper-plane"></i> Kirim tautan
        </button>
      </form>
    </div>

    {{-- Set password manual --}}
    <div style="padding:14px;border-radius:12px;background:rgba(39,58,87,.04)">
      <p style="margin:0 0 4px;font-size:13px;font-weight:700">Set password manual</p>
      <p style="margin:0 0 12px;font-size:11.5px;line-height:1.6;color:var(--muted)">
        Pakai kalau user tidak punya email aktif. Beritahu password ke user secara langsung.
      </p>
      <form method="POST" action="{{ route('admin.aqwa.user.setPassword', $user->id) }}">
        @csrf
        @method('PUT')
        <div style="display:flex;flex-direction:column;gap:8px">
          <input type="password" name="password" required minlength="8" placeholder="Password baru (min. 8 karakter)"
                 style="{{ $inputStyle }}">
          <input type="password" name="password_confirmation" required minlength="8" placeholder="Ulangi password"
                 style="{{ $inputStyle }}">
          <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm">
            <i class="fa-solid fa-key"></i> Simpan password
          </button>
        </div>
      </form>
    </div>

    {{-- Edit data akun --}}
    <div style="padding:14px;border-radius:12px;background:rgba(39,58,87,.04)">
      <p style="margin:0 0 12px;font-size:13px;font-weight:700">Edit data akun</p>
      <form method="POST" action="{{ route('admin.aqwa.user.update', $user->id) }}">
        @csrf
        @method('PUT')
        <div style="display:flex;flex-direction:column;gap:8px">
          <input type="text" name="name" required value="{{ $user->name }}" placeholder="Nama" style="{{ $inputStyle }}">
          <input type="email" name="email" required value="{{ $user->email }}" placeholder="Email" style="{{ $inputStyle }}">
          <input type="text" name="phone" value="{{ $user->phone }}" placeholder="Nomor WhatsApp" style="{{ $inputStyle }}">
          <select name="gender" required style="{{ $inputStyle }}">
            <option value="ikhwan" @selected($user->gender === 'ikhwan')>Laki-laki</option>
            <option value="akhwat" @selected($user->gender === 'akhwat')>Perempuan</option>
          </select>
          <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm">
            <i class="fa-solid fa-floppy-disk"></i> Simpan
          </button>
        </div>
      </form>
    </div>
  </div>
</div>

{{-- MEMBERSHIP --}}
<div class="adm-card" style="margin-bottom:16px">
  <div class="adm-card-head">
    <h3>Riwayat membership</h3>
    <small>{{ $memberships->count() }} catatan</small>
  </div>

  @if ($memberships->count())
    <div class="aq-table-wrap">
      <table class="aq-table">
        <thead>
          <tr>
            <th>Paket</th>
            <th>Kode member</th>
            <th>Masa aktif</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($memberships as $m)
            <tr>
              <td>{{ $m->plan?->name ?? '-' }}</td>
              <td class="num">{{ $m->member_code }}</td>
              <td class="num">
                {{ $m->starts_at?->format('d M Y') }} – {{ $m->ends_at?->format('d M Y') }}
              </td>
              <td>
                <span class="aq-badge {{ $m->status === 'active' ? 'aq-badge-ok' : 'aq-badge-muted' }}">
                  {{ ucfirst($m->status) }}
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
      <p>Akun ini belum pernah punya membership.</p>
    </div>
  @endif
</div>

{{-- PAKET PT --}}
@if ($ptPackages->count())
  <div class="adm-card" style="margin-bottom:16px">
    <div class="adm-card-head">
      <h3>Paket Personal Trainer</h3>
      <small>{{ $ptPackages->count() }} paket</small>
    </div>

    <div class="aq-table-wrap">
      <table class="aq-table">
        <thead>
          <tr>
            <th>Paket</th>
            <th>Sesi</th>
            <th>Masa berlaku</th>
            <th>PT</th>
            <th>Status</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($ptPackages as $p)
            <tr>
              <td>{{ $p->package_name }}</td>
              <td class="num">{{ $p->used_sessions }} / {{ $p->total_sessions }}</td>
              <td class="num">
                {{ $p->starts_at?->format('d M Y') }} – {{ $p->expires_at?->format('d M Y') }}
              </td>
              <td>{{ $p->trainer?->name ?? '—' }}</td>
              <td>
                <span class="aq-badge aq-badge-{{ $p->status_badge }}">{{ $p->status_label }}</span>
              </td>
              <td>
                <a class="adm-btn adm-btn-ghost adm-btn-sm" href="{{ route('admin.aqwa.pt.show', $p->id) }}">Kelola</a>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  </div>
@endif

{{-- PESANAN --}}
<div class="adm-card">
  <div class="adm-card-head">
    <h3>Pesanan terakhir</h3>
    <small>{{ $orders->count() }} pesanan</small>
  </div>

  @if ($orders->count())
    <div class="aq-table-wrap">
      <table class="aq-table">
        <thead>
          <tr>
            <th>Referensi</th>
            <th>Paket</th>
            <th>Total</th>
            <th>Status</th>
            <th>Tanggal</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($orders as $o)
            <tr>
              <td class="num">{{ $o->reference }}</td>
              <td>
                {{ $o->plan?->name ?? '-' }}
                @if ($o->ptPlan)
                  <div style="font-size:11px;color:#5b3fa8">+ {{ $o->ptPlan->name }}</div>
                @endif
              </td>
              <td class="num">Rp {{ number_format($o->total, 0, ',', '.') }}</td>
              <td>
                <span class="aq-badge {{ $o->status === 'paid' ? 'aq-badge-ok' : ($o->status === 'unpaid' ? 'aq-badge-warn' : 'aq-badge-danger') }}">
                  {{ ucfirst($o->status) }}
                </span>
              </td>
              <td class="num">{{ $o->created_at?->format('d M Y') }}</td>
              <td>
                <a class="adm-btn adm-btn-ghost adm-btn-sm" href="{{ route('admin.aqwa.order.show', $o->id) }}">Detail</a>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @else
    <div class="aq-empty">
      <i class="fa-solid fa-receipt"></i>
      <h4>Belum ada pesanan</h4>
      <p>Akun ini belum pernah membuat pesanan.</p>
    </div>
  @endif
</div>

@endsection
