@extends('admin.aqwa.layouts.app')

@section('title', 'Rekap Member')
@section('crumb', 'Penjualan')
@section('heading', 'Rekap Member')

@section('content')

<div class="adm-card" style="margin-bottom:16px">
  <div class="adm-card-head">
    <h3>Daftar member</h3>
    <a href="{{ route('admin.aqwa.recap.members.export') }}" class="adm-btn adm-btn-primary adm-btn-sm">
      <i class="fa-solid fa-file-excel"></i> Unduh Excel
    </a>
  </div>

  <p style="font-size:12px;line-height:1.6;color:var(--muted);margin:0 0 14px">
    Semua akun AQWA dengan status membership, jumlah kunjungan, dan total belanja.
    Dipakai untuk memantau member aktif dan yang perlu diperpanjang.
  </p>

  <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px;margin-bottom:16px">
    <div style="border:1px solid var(--line);border-radius:12px;padding:12px 14px;background:#fff">
      <small style="display:block;font-size:10.5px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:4px">Total member</small>
      <strong style="font-size:18px">{{ $summary['total'] }}</strong>
    </div>
    <div style="border:1px solid var(--line);border-radius:12px;padding:12px 14px;background:#fff">
      <small style="display:block;font-size:10.5px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:4px">Membership aktif</small>
      <strong style="font-size:18px;color:var(--ok)">{{ $summary['active'] }}</strong>
    </div>
    <div style="border:1px solid var(--line);border-radius:12px;padding:12px 14px;background:#fff">
      <small style="display:block;font-size:10.5px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:4px">Ikhwan / Akhwat</small>
      <strong style="font-size:18px">{{ $summary['ikhwan'] }} / {{ $summary['akhwat'] }}</strong>
    </div>
    <div style="border:1px solid var(--line);border-radius:12px;padding:12px 14px;background:#fff">
      <small style="display:block;font-size:10.5px;font-weight:800;letter-spacing:.08em;text-transform:uppercase;color:var(--muted);margin-bottom:4px">Total belanja</small>
      <strong style="font-size:18px">Rp {{ number_format($summary['spend'], 0, ',', '.') }}</strong>
    </div>
  </div>

  @if ($rows->count())
    <div class="aq-table-wrap">
      <table class="aq-table">
        <thead>
          <tr>
            <th>No</th>
            <th>Nama</th>
            <th>Kode</th>
            <th>Kategori</th>
            <th>Kontak</th>
            <th>Daftar</th>
            <th>Paket</th>
            <th>Status</th>
            <th>Berakhir</th>
            <th>Kunjungan</th>
            <th>Belanja</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($rows as $r)
            <tr>
              <td class="num">{{ $r['no'] }}</td>
              <td><strong>{{ $r['name'] }}</strong></td>
              <td><code style="font-size:11px">{{ $r['member_code'] }}</code></td>
              <td>{{ $r['gender_label'] }}</td>
              <td style="font-size:11.5px">
                {{ $r['phone'] }}
                <div style="color:var(--muted)">{{ $r['email'] }}</div>
              </td>
              <td class="num">{{ $r['joined_at']?->format('d M Y') }}</td>
              <td>{{ $r['plan'] }}</td>
              <td>
                <span class="aq-badge {{ $r['membership_status'] === 'Aktif' ? 'aq-badge-ok' : ($r['membership_status'] === 'Belum ada' ? 'aq-badge-muted' : 'aq-badge-warn') }}" style="font-size:9.5px">
                  {{ $r['membership_status'] }}
                </span>
              </td>
              <td class="num">{{ $r['membership_ends']?->format('d M Y') ?? '-' }}</td>
              <td class="num">{{ $r['visits'] }}x</td>
              <td class="num">Rp {{ number_format($r['total_spend'], 0, ',', '.') }}</td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @else
    <div class="aq-empty" style="padding:24px">
      <i class="fa-solid fa-users"></i>
      <h4>Belum ada member</h4>
    </div>
  @endif
</div>

@endsection
