# Admin AQWA — Sportainment

Admin AQWA berada di project **sportainment-stagging**, bukan di project aqwa.
Kedua project memakai **database yang sama** (`u2989710_sportr`), jadi admin
membaca/menulis tabel `aq_*` secara langsung — **tanpa API**.

## 1. Pembagian project

| Project | Peran | URL |
|---|---|---|
| `aqwa-stagging` | Sisi pelanggan AQWA (member area, checkout, presensi mandiri) | `aqwa.sportainmentrabbani.id` |
| `sportainment-stagging` | Admin Sportainment **+ Admin AQWA** | `sportainmentrabbani.id` |

## 2. Akses & switch

- Admin AQWA: `/admin/aqwa`
- Admin Sportainment: `/admin`
- Tombol **"Admin AQWA"** ada di sidebar admin Sportainment (paling bawah).
- Tombol **"Admin Sportainment"** ada di topbar admin AQWA.
- Keduanya memakai middleware `auth` + `admin` yang sama (`users.is_admin = 1`).

## 3. Struktur kode

```
app/
  Models/Aqwa/            # model untuk tabel aq_*
    AqwaUser.php
    AqwaMembership.php
    AqwaOrder.php
    AqwaAttendance.php
    AqwaPlan.php
    AqwaVoucher.php
    AqwaFacility.php
    AqwaFaq.php
    AqwaHeroSlide.php
    AqwaProgram.php
    AqwaProgramItem.php
    AqwaOperatingHour.php
    AqwaPaymentMethod.php
    AqwaSetting.php
  Services/Aqwa/
    AqwaAttendanceService.php   # sumber kebenaran presensi
  Http/Controllers/Admin/Aqwa/
    DashboardController.php
    PresensiController.php
    GymQrController.php
    MembershipController.php
    OrderController.php
    MemberController.php
    PlanController.php
    VoucherController.php
    ReportController.php
    ContentController.php
resources/views/admin/aqwa/
  layouts/app.blade.php
  dashboard.blade.php
  presensi/{index,history}.blade.php
  qr/index.blade.php
  membership/{index,show}.blade.php
  order/{index,show}.blade.php
  member/{index,show}.blade.php
  plan/{index,_form}.blade.php
  voucher/{index,_form}.blade.php
  report/index.blade.php
  content/{facility,faq,hero,program,hours,payment}.blade.php
  content/_{facility,faq,hero,program,hours,payment}-form.blade.php
public/assets/css/admin-aqwa.css
public/assets/js/jsQR.js
```

## 4. Modul

| Modul | Route | Fungsi |
|---|---|---|
| Dashboard | `/admin/aqwa` | Member aktif, di dalam gym, pendapatan, tren 14 hari, order terbaru, membership akan berakhir, distribusi paket |
| Presensi | `/admin/aqwa/presensi` | Scan QR kamera, cari manual (kode/HP/email), check-in & check-out, riwayat hari ini |
| QR Lokasi | `/admin/aqwa/qr-lokasi` | Poster QR statis untuk dicetak, ubah/generate kode |
| Membership | `/admin/aqwa/membership` | Filter aktif/akan datang/kadaluwarsa, detail, perpanjang (stack/now), ubah status |
| Pesanan | `/admin/aqwa/pesanan` | Filter status & metode, detail, verifikasi pembayaran, tolak |
| Member | `/admin/aqwa/member` | Daftar, detail, edit profil, reset password, hapus |
| Paket & Harga | `/admin/aqwa/paket` | CRUD paket membership & visit, promo, toggle aktif |
| Voucher | `/admin/aqwa/voucher` | CRUD voucher, kuota, periode, toggle |
| Laporan | `/admin/aqwa/laporan` | Rentang tanggal, pendapatan, check-in harian, per paket, per metode bayar, member teraktif |
| Konten | `/admin/aqwa/konten/*` | Fasilitas, FAQ, hero/banner, program, jam operasional, metode bayar |

## 5. QR lokasi gym

Poster QR statis dikelola di `/admin/aqwa/qr-lokasi`:

- Kode disimpan di tabel **`aq_settings`** (key `gym_qr_code`), bukan di `.env`.
- Bisa diubah manual atau digenerate acak (`AQWA-GYM-XXXXXX`).
- Poster bisa langsung dicetak (CSS `@media print` menyembunyikan sidebar & panel kanan).
- Project aqwa membaca kode ini lewat `AttendanceService::locationCode()`,
  dengan fallback ke `config('aqwa.gym_qr_code')`.

> Kalau kode diubah, **cetak ulang poster** dan ganti yang lama — kode lama
> langsung tidak berlaku.

## 6. Aturan presensi
`AqwaAttendanceService` adalah satu sumber kebenaran:

1. **Membership aktif** — hari ini di antara `starts_at..ends_at`
2. **Tiket visit lunas & belum dipakai** — `visit_date = hari ini`
3. **Jadwal gender** — ikhwan tanggal ganjil, akhwat tanggal genap
4. **Member boleh check-in berkali-kali sehari** (pagi & malam)
5. **Tiket visit hanya sekali pakai**
6. **Satu sesi terbuka pada satu waktu** — harus check-out dulu

### Kode yang bisa dicari

| Kode | Contoh |
|---|---|
| Nomor member | `AQW2612K7I` |
| Kode tiket visit | `AQW-HOX61W9VEP` |
| Referensi order | `AQW-261211-J72UUW` |
| Nomor HP | `080088008800`, `6280088008800`, `+6280088008800` |
| Email | `nama@email.com` |
| ID user | `13` |

### Format ID member

```
AQW + {YYMM} + {2 karakter acak} + {I/A}
```

`I` = Ikhwan (laki-laki), `A` = Akhwat (perempuan).
Contoh: `AQW2612K7I`, `AQW2612P3A`.

Generator: `App\Support\MemberCode::generate($gender, $date)`.

### Normalisasi nomor HP

Semua nomor HP disimpan sebagai `08xxxxxxxxxx`. Helper `App\Support\PhoneNumber`
dipakai di model hook (`saving`) dan validasi `App\Rules\PhoneNumberRule`.

## 7. Verifikasi pembayaran

`POST /admin/aqwa/pesanan/{id}/verifikasi`

Admin memasukkan:

| Field | Default | Fungsi |
|---|---|---|
| `paid_amount` | total tagihan | Nominal yang benar-benar diterima (boleh beda, mis. tanpa kode unik) |
| `payment_date` | hari ini | Tanggal transaksi masuk — **patokan tanggal mulai membership** |
| `note` | — | Catatan opsional |

Kalau nominal berbeda, sistem mencatat `amount_note` berisi selisihnya.

Setelah verifikasi:

1. `status = paid`, `paid_at = payment_date`, `verified_at = sekarang`
2. Kalau paket membership → buat baris `aq_memberships`:
   - 1 bulan = 30 hari
   - Mulai dari `payment_date`, atau **ditumpuk** setelah membership lama habis
   - `member_code` = kode permanen dari `aq_users.member_code`
3. Kalau paket visit → tiket langsung aktif
4. Buat arsip lampiran di `aq_member_documents` dengan `issued_date = payment_date`

> **Catatan:** kolom `aq_orders.verified_by` punya FK ke `aq_users` (member),
> bukan ke `users` (admin Sportainment). Karena itu hanya `verified_by_name`
> yang diisi dengan nama admin.

## 8. Dokumen keanggotaan

Admin bertanggung jawab atas **foto member** dan bisa **mengunduh dokumen**.

### Upload foto member

- Lokasi: `/admin/aqwa/member/{id}` → section "Foto member"
- Foto disimpan di `public/assets/img/aqwa/members/`
- Presensi diblokir sampai foto + tanda tangan lengkap

### Unduh dokumen

| Lokasi | Route |
|---|---|
| Detail member | `/admin/aqwa/member/{id}` → section "Dokumen keanggotaan" |
| Detail pesanan | `/admin/aqwa/pesanan/{id}` → section "Dokumen transaksi" |
| Download | `GET /admin/aqwa/dokumen/{id}/unduh` |
| Pratinjau | `GET /admin/aqwa/dokumen/{id}/pratinjau` |

PDF digenerate on-the-fly oleh `AqwaMemberDocumentPdfService` memakai view
`admin.aqwa.documents.member-statement` — **identik** dengan versi member.

Gambar (kop surat, tanda tangan, foto) diambil dari:
1. `public/...` di project ini
2. `storage/app/public/...`
3. Fallback: URL publik AQWA (`config('aqwa.public_url')`)

Tanda tangan dilakukan user di project aqwa (`/member/dokumen/tanda-tangan`).
Admin hanya bisa melihat status kelengkapan di halaman detail member.

## 9. Gambar konten

Gambar fasilitas/hero/metode bayar disimpan di project **aqwa-stagging**
(`public/assets/img/...`). Admin AQWA memakai helper
`ContentController::imageUrl()`:

- kalau file ada di project ini → `asset($path)`
- kalau tidak → `config('aqwa.public_url') . '/' . $path`

Upload baru dari admin disimpan ke `public/assets/img/aqwa/...` di project ini.

## 10. Konfigurasi

| Key | `.env` | Default |
|---|---|---|
| `aqwa.public_url` | `AQWA_PUBLIC_URL` | `https://aqwa.sportainmentrabbani.id` |

## 11. Yang dihapus dari project aqwa

Karena tidak perlu API antar-project:

- Route `/api/aqwa/*` (lookup, check-in, check-out, history, sessions)
- `app/Http/Controllers/Api/AdminScanController.php`
- CSRF exception `api/aqwa/*` di `bootstrap/app.php`
- `config('aqwa.api_key')` dan `AQWA_API_KEY` di `.env`

Presensi mandiri di sisi member (scan QR lokasi, check-out) tetap ada di
project aqwa.
