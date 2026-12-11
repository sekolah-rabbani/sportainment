# Admin Console — Sportainment Rabbani

Dokumen ini menjelaskan modul admin, alur kerja operasional, dan aturan ketersediaan slot.

## 1. Akses

| Aspek | Nilai |
|---|---|
| URL | `/admin` |
| Middleware | `auth` + `admin` (`App\Http\Middleware\EnsureAdmin`) |
| Syarat | `users.is_admin = 1` |
| Non-admin | HTTP 403 |
| Guest | Redirect ke `/login` |

Login memakai halaman publik `/login`. Setelah login, user dengan `is_admin = 1` diarahkan ke `/admin/dashboard`.

## 2. Modul

| Modul | Route | Kemampuan |
|---|---|---|
| Dashboard | `/admin` | KPI booking, pendapatan, okupansi 7 hari, tren 14 hari, antrean approval, blokir aktif, lead baru |
| Booking | `/admin/booking` | Filter status/tanggal/pencarian, detail, approve, reject, verifikasi pembayaran, catatan admin, hapus, booking manual |
| Jadwal & Blokir | `/admin/jadwal` | Matriks ketersediaan 7 hari, CRUD blokir (maintenance/internal/sekolah/event/hold), aktif/nonaktif blokir |
| Lapangan | `/admin/lapangan` | CRUD lapangan, harga 4 kolom, status operasional, urutan tampil, upload 3 foto |
| Sesi & Harga | `/admin/sesi` | CRUD sesi, kelompok harga, jam mulai/selesai, aktif/nonaktif |
| CRM | `/admin/crm` | Pipeline kanban 6 status, lead baru, detail lead, catatan aktivitas follow-up, konversi pelanggan ke lead |
| Pengguna | `/admin/user` | Pencarian/filter, detail, ubah data, jadikan/cabut admin, verifikasi, reset password, hapus |
| Artikel | `/admin/artikel` | CRUD artikel, upload gambar, terbit/draft |
| Voucher | `/admin/diskon` | CRUD kode diskon, persentase, maks potongan, limit, aktif/nonaktif |

## 3. Aturan ketersediaan slot

Sumber kebenaran tunggal: `App\Services\AvailabilityService`.

Urutan prioritas (yang pertama menang):

1. `m_lapangan.status != 1` → **closed**
2. Blokir aktif di `m_lapangan_blok` → **maintenance / internal / sekolah / event / hold**
3. Booking `t_sewa_detail.status_approval IN (1,2)` → **pending** (1) atau **booked** (2)
4. Tanggal/jam sudah lewat (WIB) → **past**
5. Selain itu → **available**

Hanya `available` yang bisa dipesan pengunjung. Semua status lain memblokir slot di kalender publik dan halaman detail lapangan.

### Cakupan blokir

| Target | Efek |
|---|---|
| `all` | Semua lapangan |
| `jenis:ID` | Semua lapangan dengan `id_jenis_lapang = ID` |
| `lap:ID` | Satu lapangan |

Blokir bisa sepanjang hari atau rentang jam tertentu. Slot dianggap terblokir bila jamnya beririsan.

### Contoh pemakaian

- **Ekskul sekolah tiap Jumat 14:00–16:00** → tipe `sekolah`, target `lap:1`, ulangi per tanggal atau buat rentang satu semester.
- **Maintenance lapangan** → tipe `maintenance`, target `lap:ID`, sepanjang hari.
- **Turnamen akhir pekan** → tipe `event`, target `all`, rentang 2 hari.

## 4. Alur booking

```
Pengunjung pilih slot (available)
        ↓
POST /booking  →  t_sewa.status_approval = 1 (pending)
        ↓
Admin buka /admin/booking/{id}
        ↓
   ┌────────────┴────────────┐
Setujui                    Tolak
status_approval = 2        status_approval = 3
detail ikut 2              detail ikut 3
slot terkunci              slot dilepas
        ↓
Verifikasi pembayaran (0 belum / 1 DP / 2 lunas)
```

Booking manual (`/admin/booking/create`) langsung membuat `status_approval = 2` dan menolak bila ada slot yang sudah terisi atau diblokir.

## 5. Skema tambahan

| Tabel | Isi |
|---|---|
| `m_lapangan_blok` | Blokir jadwal: tipe, target, periode, jam, status |
| `t_crm_lead` | Lead CRM: kontak, sumber, status, nilai potensi, follow-up |
| `t_crm_aktivitas` | Riwayat aktivitas per lead |

Kolom baru:

- `t_sewa`: `bukti_bayar`, `catatan_admin`, `sumber`, `tgl_approval`
- `m_lapangan`: `urutan`, `catatan`

## 6. Catatan data lama

`m_lapangan.id_jenis_lapang` menyimpan `m_jenis_lapang.id_lapang` (bukan `id`), dan satu `id_lapang` bisa punya beberapa baris (mis. Badminton dan Parkir). Label jenis diselesaikan lewat `Lapangan::jenisLabel()` yang memprioritaskan baris `is_arena = 1`.

## 7. Yang belum dikerjakan

- Modul AQWA Gym (`aq_*`) — ditunda sesuai permintaan.
- Upload bukti transfer dari sisi pelanggan.
- Notifikasi WhatsApp otomatis dari admin (fungsi pengiriman masih di `OrderController`).
- Export laporan (CSV/PDF).
- Audit log perubahan data.
