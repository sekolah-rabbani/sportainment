@extends('admin.aqwa.layouts.app')

@section('title', 'Detail PT — '.$trainer->name)
@section('crumb', 'Personal Trainer')
@section('heading', $trainer->name)

@section('content')

<div class="adm-card" style="margin-bottom:16px">
  <div style="display:flex;gap:16px;align-items:flex-start;flex-wrap:wrap">
    @if ($trainer->photo_src)
      <img src="{{ $trainer->photo_src }}" alt="{{ $trainer->name }}"
           style="width:88px;height:88px;border-radius:50%;object-fit:cover;flex:0 0 auto">
    @else
      <span style="width:88px;height:88px;border-radius:50%;display:grid;place-items:center;background:rgba(39,58,87,.1);font-size:24px;font-weight:800;color:var(--muted);flex:0 0 auto">
        {{ $trainer->initials }}
      </span>
    @endif

    <div style="flex:1;min-width:220px">
      <h3 style="margin:0 0 4px">{{ $trainer->name }}</h3>
      <p style="margin:0 0 8px;font-size:12.5px;color:var(--muted)">
        {{ $trainer->gender_label }}
        @if ($trainer->specialization)
          &middot; {{ $trainer->specialization }}
        @endif
      </p>

      <div style="display:flex;gap:8px;flex-wrap:wrap;margin-bottom:10px">
        <span class="aq-badge {{ $trainer->is_active ? 'aq-badge-ok' : 'aq-badge-muted' }}">
          {{ $trainer->is_active ? 'Aktif' : 'Nonaktif' }}
        </span>
        <span class="aq-badge aq-badge-muted">{{ $packages->count() }} paket</span>
      </div>

      <div style="font-size:12.5px;line-height:1.8">
        <div><strong>WhatsApp:</strong> {{ $trainer->whatsapp ?? '-' }}</div>
        @if ($trainer->email)
          <div><strong>Email:</strong> {{ $trainer->email }}</div>
        @endif
      </div>

      @if ($trainer->bio)
        <p style="margin:10px 0 0;font-size:12.5px;line-height:1.7;color:var(--body)">{{ $trainer->bio }}</p>
      @endif
    </div>

    <div style="flex:0 0 auto">
      <a class="adm-btn adm-btn-ghost adm-btn-sm" href="{{ route('admin.aqwa.trainer.index') }}">Kembali</a>
    </div>
  </div>
</div>

<div class="adm-card" style="margin-bottom:16px">
  <div class="adm-card-head">
    <h3>Member binaan</h3>
    <small>{{ $packages->count() }} paket</small>
  </div>

  @if ($packages->count())
    <div class="aq-table-wrap">
      <table class="aq-table">
        <thead>
          <tr>
            <th>Member</th>
            <th>Paket</th>
            <th>Sesi</th>
            <th>Masa berlaku</th>
            <th>Status</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($packages as $pkg)
            <tr>
              <td>
                <div class="strong">{{ $pkg->user?->name ?? '-' }}</div>
                <div style="font-size:11px;color:var(--muted)">{{ $pkg->user?->phone ?? '' }}</div>
              </td>
              <td>{{ $pkg->package_name }}</td>
              <td class="num">{{ $pkg->used_sessions }} / {{ $pkg->total_sessions }}</td>
              <td class="num">
                {{ $pkg->starts_at?->format('d M Y') }} – {{ $pkg->expires_at?->format('d M Y') }}
              </td>
              <td>
                <span class="aq-badge aq-badge-{{ $pkg->status_badge }}">{{ $pkg->status_label }}</span>
              </td>
              <td>
                <a class="adm-btn adm-btn-ghost adm-btn-sm"
                   href="{{ route('admin.aqwa.pt.show', $pkg->id) }}">Kelola</a>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @else
    <div class="aq-empty">
      <i class="fa-solid fa-users"></i>
      <h4>Belum ada member binaan</h4>
      <p>Assign PT ini ke paket PT member lewat menu Pesanan atau Paket PT.</p>
    </div>
  @endif
</div>

<div class="adm-card">
  <div class="adm-card-head">
    <h3>Sesi mendatang</h3>
    <small>{{ $sessions->count() }} sesi</small>
  </div>

  @if ($sessions->count())
    <div class="aq-table-wrap">
      <table class="aq-table">
        <thead>
          <tr>
            <th>Tanggal</th>
            <th>Jam</th>
            <th>Member</th>
            <th>Paket</th>
            <th>Status</th>
          </tr>
        </thead>
        <tbody>
          @foreach ($sessions as $s)
            <tr>
              <td class="num">{{ $s->session_date?->translatedFormat('d M Y') }}</td>
              <td class="num">{{ $s->time_range_label }}</td>
              <td>{{ $s->user?->name ?? '-' }}</td>
              <td>{{ $s->package?->package_name ?? '-' }}</td>
              <td>
                <span class="aq-badge aq-badge-{{ $s->status_badge }}">{{ $s->status_label }}</span>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @else
    <div class="aq-empty">
      <i class="fa-solid fa-calendar"></i>
      <h4>Belum ada sesi terjadwal</h4>
      <p>Jadwalkan sesi dari halaman kelola paket PT member.</p>
    </div>
  @endif
</div>

@endsection
