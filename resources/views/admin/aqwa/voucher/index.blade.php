@extends('admin.aqwa.layouts.app')

@section('title', 'Voucher AQWA')
@section('crumb', 'Penjualan')
@section('heading', 'Voucher & Diskon')

@section('content')

<div class="adm-card">
  <div class="adm-card-head">
    <h3>Daftar Voucher</h3>
    <button class="adm-btn adm-btn-primary adm-btn-sm" type="button" data-modal-open="modalVoucherBaru">
      <i class="fa-solid fa-plus"></i> Voucher baru
    </button>
  </div>

  @if ($vouchers->count())
    <div class="aq-table-wrap">
      <table class="aq-table">
        <thead>
          <tr>
            <th>Kode</th>
            <th>Nama</th>
            <th>Diskon</th>
            <th>Kuota</th>
            <th>Periode</th>
            <th>Status</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($vouchers as $v)
            <tr>
              <td class="strong">{{ $v->code }}</td>
              <td>{{ $v->name }}</td>
              <td>
                <span class="aq-badge aq-badge-navy">{{ $v->value_label }}</span>
                @if ($v->max_discount)
                  <div style="font-size:11px;color:var(--muted);margin-top:3px">
                    maks Rp {{ number_format($v->max_discount, 0, ',', '.') }}
                  </div>
                @endif
              </td>
              <td class="num">
                {{ $v->used_count }} / {{ $v->quota ?? '∞' }}
              </td>
              <td style="font-size:12px">
                @if ($v->starts_at || $v->ends_at)
                  {{ $v->starts_at?->format('d M Y') ?? '—' }} – {{ $v->ends_at?->format('d M Y') ?? '—' }}
                @else
                  <span style="color:var(--muted)">Tanpa batas</span>
                @endif
              </td>
              <td>
                <span class="aq-badge {{ $v->is_running ? 'aq-badge-ok' : 'aq-badge-muted' }}">
                  {{ $v->is_running ? 'Berjalan' : 'Tidak aktif' }}
                </span>
              </td>
              <td style="white-space:nowrap">
                <button class="adm-btn adm-btn-ghost adm-btn-sm" type="button" data-modal-open="modalVoucherEdit{{ $v->id }}">
                  Edit
                </button>
                <form method="POST" action="{{ route('admin.aqwa.voucher.toggle', $v->id) }}" style="display:inline">
                  @csrf
                  @method('PUT')
                  <button class="adm-btn adm-btn-ghost adm-btn-sm" type="submit">
                    {{ $v->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                  </button>
                </form>
                <form method="POST" action="{{ route('admin.aqwa.voucher.destroy', $v->id) }}" style="display:inline"
                      data-confirm="Hapus voucher {{ $v->code }}?">
                  @csrf
                  @method('DELETE')
                  <button class="adm-btn adm-btn-ghost adm-btn-sm" type="submit" style="color:var(--danger)">Hapus</button>
                </form>
              </td>
            </tr>
          @endforeach
        </tbody>
      </table>
    </div>
  @else
    <div class="aq-empty">
      <i class="fa-solid fa-ticket"></i>
      <h4>Belum ada voucher</h4>
      <p>Tambahkan voucher untuk memberi diskon ke member.</p>
    </div>
  @endif
</div>

{{-- MODAL BARU --}}
<div class="adm-modal" id="modalVoucherBaru">
  <div class="adm-modal-backdrop" data-modal-close></div>
  <div class="adm-modal-panel">
    <button class="adm-modal-close" type="button" data-modal-close>&times;</button>
    <h3>Voucher baru</h3>

    <form method="POST" action="{{ route('admin.aqwa.voucher.store') }}">
      @csrf
      @include('admin.aqwa.voucher._form', ['voucher' => null])
    </form>
  </div>
</div>

{{-- MODAL EDIT --}}
@foreach ($vouchers as $v)
  <div class="adm-modal" id="modalVoucherEdit{{ $v->id }}">
    <div class="adm-modal-backdrop" data-modal-close></div>
    <div class="adm-modal-panel">
      <button class="adm-modal-close" type="button" data-modal-close>&times;</button>
      <h3>Edit {{ $v->code }}</h3>

      <form method="POST" action="{{ route('admin.aqwa.voucher.update', $v->id) }}">
        @csrf
        @method('PUT')
        @include('admin.aqwa.voucher._form', ['voucher' => $v])
      </form>
    </div>
  </div>
@endforeach

@endsection
