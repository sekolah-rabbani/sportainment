@extends('admin.layouts.app')

@section('title', 'Detail Pengguna')
@section('crumb', 'Pengguna')
@section('heading', $user->name)

@section('content')

<div class="adm-page-head">
    <div>
        <h2>{{ $user->name }}</h2>
        <p>{{ $user->email }} • {{ $user->no_hp ?: 'tanpa no HP' }}</p>
    </div>
    <div class="adm-page-actions">
        <a class="adm-btn adm-btn-ghost" href="{{ route('admin.user.index') }}">
            <i class="fa-solid fa-arrow-left"></i> Kembali
        </a>
    </div>
</div>

<div class="adm-stats">
    <div class="adm-stat">
        <div class="label">Total Booking</div>
        <div class="value">{{ number_format($statistik['total_booking']) }}</div>
    </div>
    <div class="adm-stat accent-lime">
        <div class="label">Total Belanja</div>
        <div class="value" style="font-size:22px">Rp {{ number_format($statistik['total_belanja'], 0, ',', '.') }}</div>
    </div>
    <div class="adm-stat">
        <div class="label">Booking Terakhir</div>
        <div class="value" style="font-size:18px">
            {{ $statistik['booking_terakhir'] ? \Carbon\Carbon::parse($statistik['booking_terakhir'])->format('d M Y') : '—' }}
        </div>
    </div>
</div>

<div class="adm-grid adm-grid-side">
    <div>
        <div class="adm-card">
            <div class="adm-card-head"><h3>Data Akun</h3></div>

            <form method="POST" action="{{ route('admin.user.update', $user->id) }}">
                @csrf @method('PUT')

                <div class="adm-form-grid">
                    <div class="adm-field">
                        <label for="name">Nama</label>
                        <input type="text" id="name" name="name" value="{{ $user->name }}" required>
                    </div>
                    <div class="adm-field">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" value="{{ $user->email }}" required>
                    </div>
                    <div class="adm-field">
                        <label for="no_hp">No HP</label>
                        <input type="text" id="no_hp" name="no_hp" value="{{ $user->no_hp }}">
                    </div>
                    <div class="adm-field">
                        <label for="asal_instansi">Asal instansi</label>
                        <input type="text" id="asal_instansi" name="asal_instansi" value="{{ $user->asal_instansi }}">
                    </div>
                    <div class="adm-field">
                        <label for="is_admin">Peran</label>
                        <select id="is_admin" name="is_admin">
                            <option value="0" @selected((int) $user->is_admin === 0)>Pelanggan</option>
                            <option value="1" @selected((int) $user->is_admin === 1)>Admin</option>
                        </select>
                    </div>
                    <div class="adm-field">
                        <label for="is_verified">Verifikasi</label>
                        <select id="is_verified" name="is_verified">
                            <option value="0" @selected((int) $user->is_verified === 0)>Belum</option>
                            <option value="1" @selected((int) $user->is_verified === 1)>Terverifikasi</option>
                        </select>
                    </div>
                </div>

                <div class="adm-form-actions">
                    <button class="adm-btn adm-btn-lime" type="submit"><i class="fa-solid fa-floppy-disk"></i> Simpan</button>
                </div>
            </form>
        </div>

        <div class="adm-card">
            <div class="adm-card-head"><h3>Riwayat Booking</h3></div>

            @if ($order->count())
                <div class="adm-table-wrap">
                    <table class="adm-table">
                        <thead>
                            <tr>
                                <th>Kode</th>
                                <th>Total</th>
                                <th>Status</th>
                                <th>Tanggal</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($order as $item)
                                <tr>
                                    <td class="strong">{{ $item->id }}</td>
                                    <td class="num">Rp {{ number_format($item->totalBayar(), 0, ',', '.') }}</td>
                                    <td>
                                        @if ((int) $item->status_approval === 1)
                                            <span class="adm-badge adm-badge-warn">Menunggu</span>
                                        @elseif ((int) $item->status_approval === 2)
                                            <span class="adm-badge adm-badge-ok">Disetujui</span>
                                        @else
                                            <span class="adm-badge adm-badge-danger">Ditolak</span>
                                        @endif
                                    </td>
                                    <td style="font-size:11px;color:var(--muted)">
                                        {{ $item->created_at ? $item->created_at->format('d M Y') : '—' }}
                                    </td>
                                    <td>
                                        <a class="adm-btn adm-btn-sm" href="{{ route('admin.booking.show', $item->id) }}">Detail</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="adm-empty">
                    <i class="fa-solid fa-receipt"></i>
                    <h4>Belum ada booking</h4>
                    <p>Pelanggan ini belum pernah memesan.</p>
                </div>
            @endif
        </div>
    </div>

    <div>
        <div class="adm-card">
            <div class="adm-card-head"><h3>Aksi Cepat</h3></div>

            <div style="display:flex;flex-direction:column;gap:8px">
                <form method="POST" action="{{ route('admin.user.toggleAdmin', $user->id) }}">
                    @csrf @method('PUT')
                    <button class="adm-btn adm-btn-ghost" style="width:100%" type="submit">
                        <i class="fa-solid fa-user-shield"></i>
                        {{ (int) $user->is_admin === 1 ? 'Cabut akses admin' : 'Jadikan admin' }}
                    </button>
                </form>

                @if ((int) $user->is_verified === 0)
                    <form method="POST" action="{{ route('admin.user.verifikasi', $user->id) }}">
                        @csrf @method('PUT')
                        <button class="adm-btn adm-btn-lime" style="width:100%" type="submit">
                            <i class="fa-solid fa-check"></i> Verifikasi akun
                        </button>
                    </form>
                @endif

                <form method="POST" action="{{ route('admin.crm.dariUser', $user->id) }}">
                    @csrf
                    <button class="adm-btn adm-btn-ghost" style="width:100%" type="submit">
                        <i class="fa-solid fa-handshake"></i> Tambah ke CRM
                    </button>
                </form>
            </div>
        </div>

        <div class="adm-card">
            <div class="adm-card-head"><h3>Reset Password</h3></div>

            <form method="POST" action="{{ route('admin.user.resetPassword', $user->id) }}">
                @csrf @method('PUT')
                <div class="adm-field">
                    <label for="password">Password baru</label>
                    <input type="text" id="password" name="password" minlength="6" placeholder="Minimal 6 karakter" required>
                </div>
                <div class="adm-form-actions">
                    <button class="adm-btn" type="submit"><i class="fa-solid fa-key"></i> Reset</button>
                </div>
            </form>
        </div>

        <div class="adm-card">
            <div class="adm-card-head"><h3>Zona Berbahaya</h3></div>
            <form method="POST" action="{{ route('admin.user.destroy', $user->id) }}"
                  data-confirm="Hapus akun {{ $user->name }}?">
                @csrf @method('DELETE')
                <button class="adm-btn adm-btn-danger" style="width:100%" type="submit">
                    <i class="fa-solid fa-trash"></i> Hapus Akun
                </button>
            </form>
        </div>
    </div>
</div>

@endsection
