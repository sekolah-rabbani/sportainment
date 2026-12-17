@extends('admin.aqwa.layouts.app')

@section('title', 'Akun Terikat NIK')
@section('crumb', 'Pelanggan')
@section('heading', 'Akun Terikat NIK Karyawan')

@section('content')

<div class="adm-card" style="margin-bottom:16px">
  <div class="adm-card-head">
    <h3>Jadwal tagihan KPK</h3>
    <div style="display:flex;gap:8px;flex-wrap:wrap">
      <a href="{{ route('admin.aqwa.employee.index') }}" class="adm-btn adm-btn-ghost adm-btn-sm">
        <i class="fa-solid fa-arrow-left"></i> Relasi &amp; persetujuan
      </a>
      <a href="{{ route('admin.aqwa.employee.recap', ['periode' => $period]) }}" class="adm-btn adm-btn-primary adm-btn-sm">
        <i class="fa-solid fa-file-invoice-dollar"></i> Rekap {{ $period }}
      </a>
    </div>
  </div>

  <p style="font-size:12px;line-height:1.6;color:var(--muted);margin:0 0 14px">
    Semua akun AQWA yang terikat NIK karyawan. Kolom <strong>Tagihan berikutnya</strong>
    menunjukkan kapan KPK bulan berikutnya mulai — admin bisa menanyakan lebih dulu
    siapa yang mau diperpanjang, supaya gaji yang tidak setuju tidak terpotong.
  </p>

  {{-- RINGKASAN --}}
  <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px;margin-bottom:16px">
    <div style="border:1px solid var(--line);border-radius:12px;padding:12px 14px;background:#fff">
      <small style="display:block;font-size:10.5px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:4px">Total akun</small>
      <strong style="font-size:18px">{{ $ringkasan['total'] }}</strong>
    </div>
    <div style="border:1px solid var(--line);border-radius:12px;padding:12px 14px;background:#fff">
      <small style="display:block;font-size:10.5px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:4px">Jatuh tempo ≤30 hari</small>
      <strong style="font-size:18px;color:var(--warn, #b8860b)">{{ $ringkasan['due_soon'] }}</strong>
    </div>
    <div style="border:1px solid var(--line);border-radius:12px;padding:12px 14px;background:#fff">
      <small style="display:block;font-size:10.5px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:4px">Punya tagihan belum bayar</small>
      <strong style="font-size:18px;color:var(--danger)">{{ $ringkasan['unpaid'] }}</strong>
    </div>
    <div style="border:1px solid var(--line);border-radius:12px;padding:12px 14px;background:#fff">
      <small style="display:block;font-size:10.5px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:4px">Relasi menunggu</small>
      <strong style="font-size:18px">{{ $ringkasan['pending'] }}</strong>
    </div>
  </div>

  {{-- FILTER --}}
  <form method="GET" action="{{ route('admin.aqwa.employee.linked') }}" style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:16px">
    <input type="text" name="q" value="{{ $keyword }}" placeholder="Cari NIK, nama karyawan, atau nama/email member"
           style="flex:1 1 240px;padding:10px 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
    <select name="filter" style="padding:10px 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
      <option value="all" @selected($filter === 'all')>Semua status relasi</option>
      <option value="approved" @selected($filter === 'approved')>Disetujui</option>
      <option value="pending" @selected($filter === 'pending')>Menunggu</option>
      <option value="rejected" @selected($filter === 'rejected')>Ditolak</option>
    </select>
    <button type="submit" class="adm-btn adm-btn-ghost adm-btn-sm">Cari</button>
    @if ($keyword !== '' || $filter !== 'all')
      <a href="{{ route('admin.aqwa.employee.linked') }}" class="adm-btn adm-btn-ghost adm-btn-sm">Reset</a>
    @endif
  </form>

  @if ($rows->count())
    <div class="aq-table-wrap">
      <table class="aq-table">
        <thead>
          <tr>
            <th>Akun AQWA</th>
            <th>NIK / Karyawan</th>
            <th>Hubungan</th>
            <th>Membership terakhir</th>
            <th>Tagihan berikutnya</th>
            <th>Belum bayar</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($rows as $row)
            @php
              $link = $row['link'];
              $ms = $row['membership'];
            @endphp
            <tr style="{{ $row['due_soon'] ? 'background:#fffdf5' : '' }}">
              <td>
                <strong>{{ $row['user']?->name ?? '—' }}</strong>
                <div style="font-size:11px;color:var(--muted)">{{ $row['user']?->email }}</div>
                <div style="font-size:11px;color:var(--muted)">{{ $row['user']?->phone }}</div>
              </td>
              <td>
                <code style="font-size:11px">{{ $link->nik }}</code>
                <div style="font-size:11.5px">{{ $row['nama_hr'] ?? '—' }}</div>
                @if ($row['kontrak'] === 1)
                  <span class="aq-badge aq-badge-ok" style="font-size:9.5px">Karyawan aktif</span>
                @elseif ($row['kontrak'] === 0)
                  <span class="aq-badge aq-badge-danger" style="font-size:9.5px">Tidak aktif</span>
                @else
                  <span class="aq-badge aq-badge-muted" style="font-size:9.5px">Tidak ditemukan</span>
                @endif
              </td>
              <td>
                <span class="aq-badge {{ $link->isApproved() ? 'aq-badge-ok' : ($link->isRejected() ? 'aq-badge-danger' : 'aq-badge-warn') }}" style="font-size:9.5px">
                  {{ $link->statusLabel() }}
                </span>
                <div style="font-size:11px;color:var(--muted)">{{ $link->relationLabel() }}</div>
              </td>
              <td>
                @if ($ms)
                  <div style="font-size:11.5px">{{ $ms->ends_at->translatedFormat('d M Y') }}</div>
                  <span class="aq-badge {{ $ms->status_badge }}" style="font-size:9.5px">{{ $ms->status_label }}</span>
                  <div style="font-size:10.5px;color:var(--muted)">{{ $ms->plan?->name ?? '—' }}</div>
                @else
                  <span style="color:var(--muted)">Belum ada</span>
                @endif
              </td>
              <td>
                <div style="font-size:11.5px;font-weight:700">{{ $row['next_start']->translatedFormat('d M Y') }}</div>
                <div style="font-size:10.5px;color:var(--muted)">periode {{ $row['next_period'] }}</div>
                @if ($row['due_soon'])
                  <span class="aq-badge aq-badge-warn" style="font-size:9.5px">≤30 hari</span>
                @endif
              </td>
              <td>
                @if ($row['unpaid']->count())
                  @foreach ($row['unpaid'] as $u)
                    <div style="font-size:11px;line-height:1.6">
                      <a href="{{ route('admin.aqwa.order.show', $u->id) }}" style="text-decoration:underline">{{ $u->reference }}</a>
                      <span class="aq-badge aq-badge-warn" style="font-size:9px">Belum bayar</span>
                    </div>
                  @endforeach
                @else
                  <span style="color:var(--muted);font-size:11px">—</span>
                @endif
              </td>
              <td>
                <div style="display:flex;gap:6px;flex-wrap:wrap">
                  @if ($ms)
                    <a href="{{ route('admin.aqwa.membership.show', $ms->id) }}"
                       class="adm-btn adm-btn-primary adm-btn-sm" title="Perpanjang">
                      <i class="fa-solid fa-rotate"></i>
                    </a>
                  @endif
                  <a href="{{ route('admin.aqwa.member.show', $row['user']?->id) }}"
                     class="adm-btn adm-btn-ghost adm-btn-sm" title="Detail member">
                    <i class="fa-solid fa-user"></i>
                  </a>
                </div>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @else
    <div class="aq-empty" style="padding:28px">
      <i class="fa-solid fa-id-card"></i>
      <h4>Belum ada akun terikat NIK</h4>
      <p>Akun muncul di sini setelah member checkout memakai NIK karyawan.</p>
    </div>
  @endif
</div>

@endsection
