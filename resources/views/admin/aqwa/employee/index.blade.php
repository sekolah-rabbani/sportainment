@extends('admin.aqwa.layouts.app')

@section('title', 'Karyawan & KPK')
@section('crumb', 'Pelanggan')
@section('heading', 'Karyawan & KPK')

@section('content')

<div class="adm-card" style="margin-bottom:16px">
  <div class="adm-card-head">
    <h3>Relasi NIK karyawan dengan akun AQWA</h3>
    <a href="{{ route('admin.aqwa.employee.recap', ['periode' => $period]) }}" class="adm-btn adm-btn-primary adm-btn-sm">
      <i class="fa-solid fa-file-invoice-dollar"></i> Rekap {{ $period }}
    </a>
  </div>

  <p style="font-size:12px;line-height:1.6;color:var(--muted);margin:0 0 14px">
    Karyawan Yayasan Rabbani bisa membayar membership 1 Bulan dengan
    <strong>KPK (Kredit Pembelanjaan Karyawan)</strong>. Satu NIK boleh dipakai
    maksimal <strong>2 akun AQWA</strong> (karyawan + 1 keluarga).
    Data karyawan dibaca langsung dari database HR, jadi status kontrak selalu terbaru.
  </p>

  <form method="GET" action="{{ route('admin.aqwa.employee.index') }}" style="display:flex;gap:8px;margin-bottom:16px">
    <input type="text" name="q" value="{{ $keyword }}" placeholder="Cari NIK, nama karyawan, atau nama/email member"
           style="flex:1 1 auto;padding:10px 12px;border:1px solid var(--line-strong);border-radius:10px;background:#fff;font-size:13px">
    <button type="submit" class="adm-btn adm-btn-ghost adm-btn-sm">Cari</button>
    @if ($keyword !== '')
      <a href="{{ route('admin.aqwa.employee.index') }}" class="adm-btn adm-btn-ghost adm-btn-sm">Reset</a>
    @endif
  </form>

  @if ($grouped->count())
    <div style="display:flex;flex-direction:column;gap:12px">
      @foreach ($grouped as $group)
        <div style="border:1px solid var(--line);border-radius:12px;background:#fff;overflow:hidden">
          <div style="display:flex;align-items:center;gap:12px;padding:12px 14px;background:#f7f7fa;border-bottom:1px solid var(--line);flex-wrap:wrap">
            <div style="flex:1 1 auto;min-width:0">
              <strong style="display:block;font-size:13.5px">{{ $group['nama'] }}</strong>
              <small style="color:var(--muted);font-size:11.5px">
                NIK <code>{{ $group['nik'] }}</code>
                @if ($group['email']) &middot; {{ $group['email'] }} @endif
              </small>
            </div>

            @if ($group['kontrak'] === 1)
              <span class="aq-badge aq-badge-ok">Karyawan aktif</span>
            @elseif ($group['kontrak'] === 0)
              <span class="aq-badge aq-badge-danger">Tidak aktif</span>
            @else
              <span class="aq-badge aq-badge-muted">Tidak ditemukan di HR</span>
            @endif

            <span class="aq-badge {{ $group['accounts']->count() >= 2 ? 'aq-badge-warn' : 'aq-badge-muted' }}">
              {{ $group['accounts']->count() }}/2 akun
            </span>
          </div>

          <div class="aq-table-wrap">
            <table class="aq-table">
              <thead>
                <tr>
                  <th>Akun AQWA</th>
                  <th>Hubungan</th>
                  <th>Kode member</th>
                  <th>Terhubung sejak</th>
                </tr>
              </thead>
              <tbody>
                @foreach ($group['accounts'] as $link)
                  <tr>
                    <td>
                      <strong>{{ $link->user?->name ?? '—' }}</strong>
                      <div style="font-size:11px;color:var(--muted)">{{ $link->user?->email }}</div>
                    </td>
                    <td>
                      <span class="aq-badge {{ $link->relation === 'self' ? 'aq-badge-ok' : 'aq-badge-muted' }}">
                        {{ $link->relationLabel() }}
                      </span>
                    </td>
                    <td>
                      @if ($link->user?->member_code)
                        <code style="font-size:11px">{{ $link->user->member_code }}</code>
                      @else
                        <span style="color:var(--muted)">—</span>
                      @endif
                    </td>
                    <td class="num">{{ $link->created_at?->translatedFormat('d M Y') }}</td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        </div>
      @endforeach
    </div>

    <div style="margin-top:14px">{{ $links->links() }}</div>
  @else
    <div class="aq-empty" style="padding:28px">
      <i class="fa-solid fa-id-card"></i>
      <h4>Belum ada akun terhubung ke NIK</h4>
      <p>Relasi muncul otomatis saat member checkout memakai NIK karyawan.</p>
    </div>
  @endif
</div>

{{-- PESANAN KPK MENUNGGU VERIFIKASI --}}
<div class="adm-card">
  <div class="adm-card-head">
    <h3>Pesanan KPK menunggu verifikasi</h3>
    <small>{{ $pending->count() }} pesanan</small>
  </div>

  @if ($pending->count())
    <div class="aq-table-wrap">
      <table class="aq-table">
        <thead>
          <tr>
            <th>Referensi</th>
            <th>Pendaftar</th>
            <th>NIK</th>
            <th>Paket</th>
            <th>Nilai</th>
            <th>Dibuat</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($pending as $order)
            <tr>
              <td><code style="font-size:11px">{{ $order->reference }}</code></td>
              <td>
                <strong>{{ $order->user?->name ?? '—' }}</strong>
                <div style="font-size:11px;color:var(--muted)">{{ $order->user?->phone }}</div>
              </td>
              <td>
                <code style="font-size:11px">{{ $order->employee_nik }}</code>
                <div style="font-size:11px;color:var(--muted)">{{ $order->employee_name }}</div>
              </td>
              <td>{{ $order->plan?->name ?? '—' }}</td>
              <td class="num">Rp {{ number_format($order->total, 0, ',', '.') }}</td>
              <td class="num">{{ $order->created_at?->translatedFormat('d M Y') }}</td>
              <td>
                <a href="{{ route('admin.aqwa.order.show', $order->id) }}" class="adm-btn adm-btn-ghost adm-btn-sm">
                  Detail
                </a>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @else
    <div class="aq-empty" style="padding:24px">
      <i class="fa-solid fa-circle-check"></i>
      <h4>Tidak ada pesanan KPK tertunda</h4>
      <p>Semua pesanan KPK sudah diverifikasi.</p>
    </div>
  @endif
</div>

@endsection
