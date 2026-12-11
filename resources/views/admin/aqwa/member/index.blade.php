@extends('admin.aqwa.layouts.app')

@section('title', 'Member AQWA')
@section('crumb', 'Pelanggan')
@section('heading', 'Member AQWA')

@section('content')

<div class="aq-stats">
  <div class="aq-stat is-dark">
    <div class="aq-stat-label">Total member</div>
    <div class="aq-stat-value">{{ number_format($hitung['all'], 0, ',', '.') }}</div>
  </div>
  <div class="aq-stat is-yellow">
    <div class="aq-stat-label">Member aktif</div>
    <div class="aq-stat-value">{{ number_format($hitung['active'], 0, ',', '.') }}</div>
    <div class="aq-stat-sub">punya membership berlaku</div>
  </div>
  <div class="aq-stat">
    <div class="aq-stat-label">Tanpa membership</div>
    <div class="aq-stat-value">{{ number_format($hitung['none'], 0, ',', '.') }}</div>
    <div class="aq-stat-sub">belum pernah beli paket</div>
  </div>
</div>

<div class="adm-card">
  <div class="adm-card-head">
    <h3>Daftar Member</h3>
    <small>{{ $members->total() }} data</small>
  </div>

  <form method="GET" action="{{ route('admin.aqwa.member.index') }}" class="aq-filters">
    <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama, email, atau nomor HP">
    <select name="gender">
      <option value="">Semua kategori</option>
      <option value="ikhwan" @selected(request('gender') === 'ikhwan')>Laki-laki</option>
      <option value="akhwat" @selected(request('gender') === 'akhwat')>Perempuan</option>
    </select>
    <select name="status">
      <option value="">Semua status</option>
      <option value="active" @selected(request('status') === 'active')>Punya membership aktif</option>
      <option value="none" @selected(request('status') === 'none')>Tanpa membership</option>
    </select>
    <button type="submit" class="adm-btn adm-btn-primary adm-btn-sm">
      <i class="fa-solid fa-filter"></i> Filter
    </button>
    @if (request()->hasAny(['q', 'gender', 'status']))
      <a class="adm-btn adm-btn-ghost adm-btn-sm" href="{{ route('admin.aqwa.member.index') }}">Reset</a>
    @endif
  </form>

  @if ($members->count())
    <div class="aq-table-wrap">
      <table class="aq-table">
        <thead>
          <tr>
            <th>Nama</th>
            <th>Kontak</th>
            <th>Kategori</th>
            <th>Membership</th>
            <th>Bergabung</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($members as $m)
            @php $aktif = $m->activeMembership; @endphp
            <tr>
              <td class="strong">{{ $m->name }}</td>
              <td>
                <div style="font-size:12px">{{ $m->email }}</div>
                @if ($m->phone)
                  <div style="font-size:11px;color:var(--muted)">{{ $m->phone }}</div>
                @endif
              </td>
              <td>{{ $m->gender_label }}</td>
              <td>
                @if ($aktif)
                  <span class="aq-badge aq-badge-ok">Aktif</span>
                  <div style="font-size:11px;color:var(--muted);margin-top:3px">
                    sisa {{ $aktif->days_left }} hari
                  </div>
                @else
                  <span class="aq-badge aq-badge-muted">Tidak aktif</span>
                @endif
              </td>
              <td class="num">{{ $m->created_at?->format('d M Y') }}</td>
              <td>
                <a class="adm-btn adm-btn-ghost adm-btn-sm" href="{{ route('admin.aqwa.member.show', $m->id) }}">Detail</a>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>

    <div style="margin-top:14px">{{ $members->links() }}</div>
  @else
    <div class="aq-empty">
      <i class="fa-solid fa-users"></i>
      <h4>Belum ada member</h4>
      <p>Tidak ada data yang cocok dengan filter.</p>
    </div>
  @endif
</div>

@endsection
