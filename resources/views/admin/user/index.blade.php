@extends('admin.layouts.app')

@section('title', 'Pengguna')
@section('crumb', 'Pelanggan')
@section('heading', 'Pengguna')

@section('content')

<div class="adm-page-head">
    <div>
        <h2>Kelola <em>Akun</em></h2>
        <p>Verifikasi akun, atur hak akses admin, reset password, dan lihat riwayat booking pelanggan.</p>
    </div>
</div>

<div class="adm-card">
    <form class="adm-filters" method="GET" action="{{ route('admin.user.index') }}">
        <div class="adm-field">
            <label for="q">Cari</label>
            <input type="text" id="q" name="q" value="{{ $cari }}" placeholder="Nama, email, atau no HP">
        </div>
        <div class="adm-field">
            <label for="filter">Filter</label>
            <select id="filter" name="filter">
                <option value="semua" @selected($filter === 'semua')>Semua ({{ $hitung['semua'] }})</option>
                <option value="admin" @selected($filter === 'admin')>Admin ({{ $hitung['admin'] }})</option>
                <option value="pelanggan" @selected($filter === 'pelanggan')>Pelanggan ({{ $hitung['pelanggan'] }})</option>
                <option value="belum_verifikasi" @selected($filter === 'belum_verifikasi')>Belum verifikasi ({{ $hitung['belum_verifikasi'] }})</option>
            </select>
        </div>
        <button class="adm-btn" type="submit"><i class="fa-solid fa-filter"></i> Terapkan</button>
        <a class="adm-btn adm-btn-ghost" href="{{ route('admin.user.index') }}">Reset</a>
    </form>

    @if ($user->count())
        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Kontak</th>
                        <th>Instansi</th>
                        <th>Peran</th>
                        <th>Verifikasi</th>
                        <th>Terdaftar</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($user as $item)
                        <tr>
                            <td class="strong">{{ $item->name }}</td>
                            <td style="font-size:11px">
                                {{ $item->email }}
                                <div style="color:var(--muted)">{{ $item->no_hp ?: '—' }}</div>
                            </td>
                            <td>{{ $item->asal_instansi ?: '—' }}</td>
                            <td>
                                @if ((int) $item->is_admin === 1)
                                    <span class="adm-badge adm-badge-violet">Admin</span>
                                @else
                                    <span class="adm-badge adm-badge-muted">Pelanggan</span>
                                @endif
                            </td>
                            <td>
                                @if ((int) $item->is_verified === 1)
                                    <span class="adm-badge adm-badge-ok">Terverifikasi</span>
                                @else
                                    <span class="adm-badge adm-badge-warn">Belum</span>
                                @endif
                            </td>
                            <td style="font-size:11px;color:var(--muted)">
                                {{ $item->created_at ? $item->created_at->format('d M Y') : '—' }}
                            </td>
                            <td>
                                <div class="actions">
                                    <a class="adm-btn adm-btn-sm" href="{{ route('admin.user.show', $item->id) }}">
                                        <i class="fa-solid fa-eye"></i>
                                    </a>
                                    <form method="POST" action="{{ route('admin.crm.dariUser', $item->id) }}">
                                        @csrf
                                        <button class="adm-btn adm-btn-ghost adm-btn-sm" type="submit" title="Tambah ke CRM">
                                            <i class="fa-solid fa-handshake"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        <div style="margin-top:16px">{{ $user->links('pagination.admin') }}</div>
    @else
        <div class="adm-empty">
            <i class="fa-solid fa-users"></i>
            <h4>Tidak ada pengguna</h4>
            <p>Belum ada akun yang cocok dengan filter ini.</p>
        </div>
    @endif
</div>

@endsection
