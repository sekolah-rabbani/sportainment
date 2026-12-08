@extends('layouts.app')

@section('title', 'Edit Profil — Sportainment Rabbani')
@section('meta_description', 'Perbarui data profil Sportainment Rabbani Anda.')

@section('content')

<section class="page-hero">
    <p class="eyebrow"><i></i> KEEP IT UPDATED</p>
    <h1>EDIT<br><em>PROFIL.</em></h1>
    <p>Pastikan nama dan nomor WhatsApp selalu aktif agar konfirmasi booking tidak terhambat.</p>
</section>

<section class="detail-section">
    <div class="account-layout">
        @include('partials.account-nav')

        <div class="detail-main">
            <div class="panel">
                <h2 class="panel-title">Data profil</h2>

                <form action="{{ route('profile.update', $user->id) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="field">
                        <label for="name">NAMA LENGKAP</label>
                        <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required>
                    </div>

                    <div class="field">
                        <label for="email">EMAIL</label>
                        <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" required>
                    </div>

                    <div class="field">
                        <label for="no_hp">NO. HP / WHATSAPP</label>
                        <input type="text" id="no_hp" name="no_hp" value="{{ old('no_hp', $user->no_hp) }}"
                               inputmode="numeric" required>
                    </div>

                    <div class="field">
                        <label for="asal_instansi">ASAL INSTANSI</label>
                        <input type="text" id="asal_instansi" name="asal_instansi"
                               value="{{ old('asal_instansi', $user->asal_instansi) }}">
                    </div>

                    <div class="row-between mt-3">
                        <button type="submit" class="btn btn-dark">
                            SIMPAN PERUBAHAN <span aria-hidden="true">↗</span>
                        </button>
                        <a href="{{ route('profile') }}" class="btn btn-outline">BATAL</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
</section>

@endsection
