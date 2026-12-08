@extends('layouts.app')

@section('title', 'Profil Saya — Sportainment Rabbani')
@section('meta_description', 'Kelola data profil Sportainment Rabbani Anda.')

@section('content')

<section class="page-hero">
    <p class="eyebrow"><i></i> YOUR ACCOUNT</p>
    <h1>PROFIL<br><em>SAYA.</em></h1>
    <p>Kelola data diri dan nomor WhatsApp yang dipakai untuk konfirmasi booking.</p>
</section>

<section class="detail-section">
    <div class="account-layout">
        @include('partials.account-nav')

        <div class="detail-main">
            @if (! $user->no_hp)
                <div class="alert alert-danger" style="margin:0">
                    <span>Nomor WhatsApp belum diisi. Lengkapi dulu agar booking bisa dikonfirmasi.</span>
                </div>
            @endif

            <div class="panel">
                <div class="row-between mb-3">
                    <h2 class="panel-title mb-0">Data profil</h2>
                    <a href="{{ route('profile.id', $user->id) }}" class="btn btn-sm btn-dark">
                        EDIT PROFIL <span aria-hidden="true">↗</span>
                    </a>
                </div>

                <dl class="mb-0">
                    <div class="detail-row">
                        <dt>Nama lengkap</dt>
                        <dd>{{ $user->name }}</dd>
                    </div>
                    <div class="detail-row">
                        <dt>Email</dt>
                        <dd>{{ $user->email }}</dd>
                    </div>
                    <div class="detail-row">
                        <dt>No. HP / WhatsApp</dt>
                        <dd>
                            @if ($user->no_hp)
                                {{ $user->no_hp }}
                            @else
                                <span class="badge badge-danger">BELUM DIISI</span>
                            @endif
                        </dd>
                    </div>
                    <div class="detail-row">
                        <dt>Asal instansi</dt>
                        <dd>{{ $user->asal_instansi ?: '—' }}</dd>
                    </div>
                </dl>
            </div>

            <div class="panel">
                <h2 class="panel-title">Butuh bantuan?</h2>
                <p style="font-size:12px;line-height:1.8;color:var(--muted)">
                    Jika ada data yang perlu diubah tetapi tidak bisa lewat halaman ini,
                    hubungi tim Sportainment Rabbani melalui WhatsApp resmi.
                </p>
                <a href="{{ route('order.index') }}" class="btn btn-outline btn-sm mt-2">
                    LIHAT PESANAN SAYA <span aria-hidden="true">↗</span>
                </a>
            </div>
        </div>
    </div>
</section>

@endsection
