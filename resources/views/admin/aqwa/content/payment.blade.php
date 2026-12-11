@extends('admin.aqwa.layouts.app')

@section('title', 'Metode Bayar AQWA')
@section('crumb', 'Konten')
@section('heading', 'Metode Pembayaran')

@section('content')

<div class="adm-card">
  <div class="adm-card-head">
    <h3>Metode Pembayaran</h3>
    <button class="adm-btn adm-btn-primary adm-btn-sm" type="button" data-modal-open="modalPaymentBaru">
      <i class="fa-solid fa-plus"></i> Metode baru
    </button>
  </div>

  @if ($items->count())
    <div class="aq-table-wrap">
      <table class="aq-table">
        <thead>
          <tr>
            <th>Nama</th>
            <th>Kode</th>
            <th>Tipe</th>
            <th>Rekening</th>
            <th>Status</th>
            <th></th>
          </tr>
        </thead>
        <tbody>
          @foreach ($items as $item)
            <tr>
              <td class="strong">
                <div style="display:flex;align-items:center;gap:8px">
                  @if ($item->logo)
                    <img src="{{ \App\Http\Controllers\Admin\Aqwa\ContentController::imageUrl($item->logo) }}" alt="" style="width:28px;height:28px;object-fit:contain;border-radius:5px;background:#fff">
                  @endif
                  {{ $item->name }}
                </div>
              </td>
              <td class="num">{{ $item->code }}</td>
              <td><span class="aq-badge aq-badge-navy">{{ $item->type_label }}</span></td>
              <td style="font-size:12px">
                @if ($item->account_number)
                  {{ $item->bank_name }} — {{ $item->account_number }}
                  <div style="font-size:11px;color:var(--muted)">{{ $item->account_holder }}</div>
                @else
                  <span style="color:var(--muted)">—</span>
                @endif
              </td>
              <td>
                <span class="aq-badge {{ $item->is_visible ? 'aq-badge-ok' : 'aq-badge-muted' }}">
                  {{ $item->is_visible ? 'Tampil' : 'Disembunyikan' }}
                </span>
                @unless ($item->is_available)
                  <span class="aq-badge aq-badge-danger">Nonaktif</span>
                @endunless
              </td>
              <td style="white-space:nowrap">
                <button class="adm-btn adm-btn-ghost adm-btn-sm" type="button" data-modal-open="modalPaymentEdit{{ $item->id }}">Edit</button>
                <form method="POST" action="{{ route('admin.aqwa.content.payment.destroy', $item->id) }}" style="display:inline"
                      data-confirm="Hapus metode {{ $item->name }}?">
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
      <i class="fa-solid fa-credit-card"></i>
      <h4>Belum ada metode pembayaran</h4>
      <p>Tambahkan metode pembayaran untuk checkout AQWA.</p>
    </div>
  @endif
</div>

<div class="adm-modal" id="modalPaymentBaru">
  <div class="adm-modal-backdrop" data-modal-close></div>
  <div class="adm-modal-panel">
    <button class="adm-modal-close" type="button" data-modal-close>&times;</button>
    <h3>Metode baru</h3>

    <form method="POST" action="{{ route('admin.aqwa.content.payment.store') }}" enctype="multipart/form-data">
      @csrf
      @include('admin.aqwa.content._payment-form', ['item' => null])
    </form>
  </div>
</div>

@foreach ($items as $item)
  <div class="adm-modal" id="modalPaymentEdit{{ $item->id }}">
    <div class="adm-modal-backdrop" data-modal-close></div>
    <div class="adm-modal-panel">
      <button class="adm-modal-close" type="button" data-modal-close>&times;</button>
      <h3>Edit {{ $item->name }}</h3>

      <form method="POST" action="{{ route('admin.aqwa.content.payment.update', $item->id) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('admin.aqwa.content._payment-form', ['item' => $item])
      </form>
    </div>
  </div>
@endforeach

@endsection
