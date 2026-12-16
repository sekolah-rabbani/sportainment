# DEPLOY-AQWA — Admin AQWA di sportainment-stagging

Panduan langkah manual untuk modul **Admin AQWA** (`/admin/aqwa`) yang baru
ditambahkan ke project ini. Untuk deploy dasar Laravel 13, lihat `DEPLOY.md`.

> Project ini berbagi **satu database** dengan `aqwa-stagging`.
> Lihat juga `aqwa-stagging/DEPLOY.md` untuk sisi member.

---

## 1. Ringkasan: apa yang TIDAK ikut git

| Item | Status | Aksi di server |
|---|---|---|
| `.env` | gitignored | **Buat manual** dari `.env.example` |
| `vendor/` | gitignored | `composer install` |
| `public/storage` | gitignored | `php artisan storage:link` |
| `public/assets/img/aqwa/members/` | tidak di-track | Dibuat otomatis saat admin upload foto |
| `public/assets/img/artikel/` | tidak di-track | Dibuat otomatis saat admin upload gambar |
| `public/assets/img/lapangan/` | tidak di-track | Dibuat otomatis saat admin upload foto |
| `storage/fonts/` | gitignored | Dibuat otomatis saat PDF pertama digenerate |

**Yang IKUT git (tidak perlu disalin manual):**

- `public/assets/css/admin.css`, `admin-aqwa.css`
- `public/assets/js/jsQR.js` (scan QR presensi)
- `public/assets/img/letterhead-aqwa.{jpg,png}` (kop surat PDF)
- `public/assets/img/letterhead-lampiran.jpg` (latar lampiran PDF)
- `public/assets/fonts/cambria-{regular,bold,italic}.ttf` — **hanya ada di
  aqwa-stagging**; sportainment membacanya lewat `SharedImage`/path sibling

> **Penting:** font Cambria untuk PDF **tidak** ada di repo ini. Kalau kedua
> project tidak berada di server yang sama, PDF dari admin akan memakai font
> fallback. Solusi: salin `public/assets/fonts/` dari aqwa-stagging ke
> sportainment, atau pastikan `AQWA_SIBLING_PATH` benar.

### 1.1 Perbaikan kode yang ikut deploy ini

| File | Perbaikan |
|---|---|
| `config/aqwa.php` | Tambah `sibling_paths` |
| `app/Support/SharedImage.php` | `otherProjectRoots()` baca `aqwa.sibling_paths`; fallback URL tidak lagi kehilangan prefix `storage/` |
| `app/Http/Controllers/Admin/LapanganController.php` | `mkdir` guard untuk `public/assets/img/lapangan` |
| `app/Http/Controllers/Admin/ArtikelController.php` | `mkdir` guard untuk `public/assets/img/artikel` |
| `app/Services/Aqwa/AqwaMemberDocumentPdfService.php` | `mkdir` guard untuk `storage/fonts` — sebelumnya PDF gagal total di server baru (`fwrite(): Argument #1 must be of type resource, false given`) |
| `.env.example` | Tambah `APP_TIMEZONE`, `APP_LOCALE=id`, `AQWA_PUBLIC_URL`, sibling path |

### 1.2 Perbaikan bug produksi (rilis terbaru)

| File | Perbaikan |
|---|---|
| `bootstrap/fix-query-string.php` (baru) | **Penyebab pencarian presensi & semua filter kosong di produksi** — server mengisi `QUERY_STRING` dengan path + query, sehingga parameter pertama hilang |
| `public/index.php` | Muat `fix-query-string.php` sebelum Laravel membaca request |
| `app/Http/Middleware/AllowCamera.php` (baru) | Set `Permissions-Policy: camera=(self)` — **penyebab utama kamera tidak terbuka** |
| `bootstrap/app.php` | Daftarkan middleware `AllowCamera` di grup `web` |
| `public/.htaccess` | `Header unset` + `Header always set Permissions-Policy` sebagai lapis kedua |
| `app/Providers/AppServiceProvider.php` | Badge pesanan menghitung semua pesanan yang menunggu verifikasi (termasuk tunai) |
| `app/Services/Aqwa/AqwaAttendanceService.php` | Lookup presensi menerima kode member, nama, telepon, email, kode check-in |
| `app/Http/Controllers/Admin/Aqwa/MemberController.php` | Foto member bisa diunggah dari berkas, bukan hanya kamera |
| `app/Support/SharedImage.php` | `exists()` untuk validasi path gambar lintas project |
| `app/Models/Aqwa/AqwaUser.php` | `memberPhotoExists()`, `signatureExists()` |
| `resources/views/admin/aqwa/presensi/index.blade.php` | Foto profil tampil di hasil pencarian; kamera punya 3 fallback |
| `resources/views/admin/aqwa/member/show.blade.php` | Kamera + unggah berkas, dengan panduan posisi |
| `resources/views/admin/aqwa/documents/member-statement.blade.php` | Latar HD per halaman + latar INVOICE untuk lampiran |
| `app/Services/Aqwa/AqwaMemberDocumentPdfService.php` | Pakai `letterhead-lampiran.jpg` |
| `public/assets/img/letterhead-aqwa.jpg` | Diganti versi HD (1240×1754) |
| `public/assets/img/letterhead-lampiran.jpg` (baru) | Latar lampiran HD |

> **Wajib:** `letterhead-lampiran.jpg` harus ikut ter-deploy. Kalau tidak,
> halaman lampiran akan tampil tanpa latar.

### 1.2b Query string hilang di produksi (pencarian & filter kosong)

**Gejala:** kotak pencarian presensi selalu kosong, semua filter dan pagination
tidak berpengaruh, padahal URL-nya benar (`?q=AQW2612OAI`). Di lokal normal.

**Penyebab:** vhost `sportainmentrabbani.id` mengisi `$_SERVER['QUERY_STRING']`
dengan **path + query**, bukan query saja:

```
REQUEST_URI  : /admin/aqwa/presensi?q=AQW2612OAI
QUERY_STRING : //admin/aqwa/presensi?q=AQW2612OAI   <-- salah
```

PHP mem-parse parameter pertama sebagai `//admin/aqwa/presensi?q`, sehingga
`$_GET['q']` tidak pernah ada. Parameter kedua dan seterusnya tetap masuk —
itulah sebabnya `?x=1&q=AQW2612OAI` justru berhasil.

**Perbaikan:** `bootstrap/fix-query-string.php` membangun ulang `$_GET` dari
bagian setelah path. Pada server yang normal berkas ini tidak melakukan apa pun
(aman untuk aqwa juga).

**Cek setelah deploy:**

```bash
curl -s "https://sportainmentrabbani.id/api/jadwal?start=2026-12-20" | head -c 60
# Harus berisi "start":"2026-12-20" — kalau masih tanggal hari ini, perbaikan
# belum aktif (pastikan public/index.php ikut ter-upload).
```

### 1.3 Header `Permissions-Policy` — kamera diblokir server

**Gejala:** tombol "Buka kamera" menampilkan "Izin kamera diblokir", tapi
browser **tidak pernah** menampilkan prompt izin. Di DevTools Console muncul
`Permissions policy violation: camera is not allowed in this document`.

**Penyebab:** origin server mengirim `Permissions-Policy: camera=()`. Header ini
memblokir kamera di level dokumen, sehingga `getUserMedia()` langsung gagal
dengan `NotAllowedError` **tanpa** sempat meminta izin ke pengguna. Cek di
Console:

```js
await navigator.permissions.query({ name: 'camera' })  // -> state: "denied"
```

Kalau `state` sudah `"denied"` sebelum pengguna memilih apa pun, blokirnya dari
server, bukan dari pengguna.

**Cara membedakan blokir server vs blokir pengguna** — ukur waktunya:

```js
const t0 = performance.now();
try { await navigator.mediaDevices.getUserMedia({ video: true }); }
catch (e) { console.log(e.name, performance.now() - t0, 'ms'); }
```

| Hasil | Arti |
|---|---|
| Gagal `NotAllowedError` dalam **< 50 ms** | Diblokir **server** — prompt tidak akan pernah muncul |
| Menggantung beberapa detik lalu `NotAllowedError` | Diblokir **pengguna** — prompt muncul, Anda menekan Block |
| Menggantung lalu berhasil | Prompt muncul, Anda menekan Allow |

Kalau gagal dalam hitungan milidetik, jangan buang waktu mengurus setting
browser atau ikon gembok di address bar — blokirnya dari header server.

**Origin server adalah nginx, bukan Apache.** Buktinya, halaman 403 bawaan
server:

```
<html><head><title>403 Forbidden</title></head>
<body><center><h1>403 Forbidden</h1></center>
<hr><center>nginx/1.30.7</center></body></html>
```

Konsekuensinya **`public/.htaccess` diabaikan** untuk header. Blok
`Header unset` / `Header set` di `.htaccess` tidak akan berefek — sudah
dibuktikan: setelah `.htaccess` di-deploy, file statis tetap hanya menerima
`camera=()`, tanpa `camera=(self)`.

**Perbaikan — pilih salah satu:**

**A. Ubah konfigurasi nginx (paling rapi).** Cari baris yang mengirim header
`camera=()` (biasanya di `/etc/nginx/nginx.conf`, `conf.d/*.conf`, atau
`sites-available/*`), lalu ubah atau hapus:

```nginx
# HAPUS atau UBAH baris seperti ini:
# add_header Permissions-Policy "camera=(), microphone=(), geolocation=()" always;

# Menjadi:
add_header Permissions-Policy "camera=(self), microphone=(), geolocation=(self)" always;
```

Kalau baris itu ada di level `http { }` (berlaku semua vhost), lebih baik
dihapus di sana dan ditambahkan per-vhost supaya aqwa tidak ikut berubah.

Lalu:

```bash
sudo nginx -t && sudo systemctl reload nginx
```

**B. Cloudflare Transform Rule (tanpa akses server).** Kalau tidak bisa mengubah
nginx, pakai **Cloudflare → Rules → Transform Rules → Modify Response Header**:

- Action: **Set static**
- Header name: `Permissions-Policy`
- Value: `camera=(self), microphone=(), geolocation=(self)`

Transform Rule **mengganti** header, bukan menambah, jadi hasil akhirnya hanya
satu header. Ini bekerja meskipun origin mengirim `camera=()`.

**Cek berhasil** — harus muncul **satu** baris saja, dan nilainya `camera=(self)`:

```bash
curl -sI https://sportainmentrabbani.id/login | grep -i permissions-policy
```

Kalau masih dua baris, perbaikan belum aktif. Kalau satu baris tapi masih
`camera=()`, berarti masih ada `add_header` lain di nginx.

> **Catatan:** middleware `AllowCamera` dan blok `.htaccess` tetap dipertahankan
> sebagai lapis kedua — berguna kalau suatu saat server dipindah ke Apache.
> Tapi selama origin-nya nginx, keduanya tidak bisa menang melawan header nginx.

---

## 2. Kebutuhan server

### 2.1 PHP

| Item | Nilai |
|---|---|
| Versi | **>= 8.3** (diuji 8.5.12) |
| Ekstensi wajib | `pdo_mysql`, `mbstring`, `openssl`, `fileinfo`, `zip`, `gd`, `intl`, `dom`, `xml`, `curl` |

**`gd` harus punya WebP + FreeType** (QR poster & kartu member):

```bash
php -r "print_r(gd_info());"
# Harus: FreeType Support => 1, WebP Support => 1
```

**`intl` wajib** — tanggal Indonesia di admin AQWA memakai
`translatedFormat()`.

```bash
sudo apt install php8.5-intl php8.5-gd php8.5-mysql php8.5-mbstring php8.5-xml php8.5-zip php8.5-curl
```

> **imagick TIDAK diperlukan.**

### 2.2 Composer

```bash
composer --version   # butuh Composer 2
```

---

## 3. Package yang harus diinstal

| Package | Versi | Dipakai untuk |
|---|---|---|
| `barryvdh/laravel-dompdf` | `^3.1` | PDF surat pernyataan dari sisi admin |
| `simplesoftwareio/simple-qrcode` | `^4.2` | Poster QR lokasi gym |
| `almasaeed2010/adminlte` | `~3.2` | Tema admin (sudah lama dipakai) |
| `guzzlehttp/guzzle` | `^7.9` | HTTP client |
| `laravel/sanctum` | `^4.5` | Token API |
| `laravel/socialite` | `^5.33` | Login Google |

Semua sudah ada di `composer.lock`:

```bash
composer install --no-dev --optimize-autoloader --no-interaction
```

Jangan jalankan `composer update` di produksi.

---

## 4. `.env` — variabel yang wajib diisi

### 4.1 Wajib benar

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:...              # PAKAI KEY LAMA kalau .env sudah ada
APP_URL=https://sportainmentrabbani.id

APP_TIMEZONE=Asia/Jakarta
APP_LOCALE=id
APP_FALLBACK_LOCALE=en
APP_FAKER_LOCALE=id_ID

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=u2989710_sportr
DB_USERNAME=...
DB_PASSWORD=...
```

> **BARU — `APP_TIMEZONE=Asia/Jakarta` dan `APP_LOCALE=id`.**
> Sebelumnya project ini berjalan **UTC** dan **en**, sehingga tanggal di
> admin AQWA bisa mundur 7 jam dan nama bulan tetap Inggris.
>
> Kode admin AQWA sudah memakai `Carbon::now('Asia/Jakarta')` secara
> eksplisit, jadi tetap aman — tapi `APP_TIMEZONE` membuat seluruh aplikasi
> konsisten.

### 4.2 Berbagi gambar dengan aqwa (BARU)

Foto member disimpan di project ini, tanda tangan disimpan di aqwa. Supaya
keduanya bisa saling tampil:

```dotenv
AQWA_PUBLIC_URL=https://aqwa.sportainmentrabbani.id

# Opsional — hanya kalau nama folder di server beda
AQWA_SIBLING_PATH=/var/www/aqwa.sportainmentrabbani.id
SPORTAINMENT_SIBLING_PATH=/var/www/gnigats.sportainmentrabbani.id
```

Kalau folder bersebelahan dengan nama default (`aqwa-stagging`,
`sportainment-stagging`), boleh dikosongkan.

### 4.3 Login Google (sudah ada sebelumnya)

```dotenv
GOOGLE_CLIENT_ID=...
GOOGLE_CLIENT_SECRET=...
GOOGLE_REDIRECT_URI=${APP_URL}/auth/google/callback
```

Redirect URI harus didaftarkan di Google Cloud Console.

### 4.4 Email

```dotenv
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=...
MAIL_PASSWORD=...          # App Password Gmail
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS="noreply@sportainmentrabbani.id"
MAIL_FROM_NAME="SPORTAINMENT RABBANI"
```

### 4.5 Nama tabel queue/cache/session (JANGAN diubah)

Karena database dipakai bersama aqwa, tabel infrastruktur di project ini
**tanpa** prefix:

| Config | Nilai |
|---|---|
| `DB_QUEUE_TABLE` | `jobs` |
| `queue.batching.table` | `job_batches` |
| `queue.failed.table` | `failed_jobs` |
| `cache.stores.database.table` | `cache` |
| `session.table` | `sessions` |

Jangan diubah ke `aq_*` — itu milik aqwa-stagging.

---

## 5. Langkah deploy

```bash
cd /var/www/gnigats.sportainmentrabbani.id

# 1. Dependensi
composer install --no-dev --optimize-autoloader --no-interaction

# 2. Symlink storage (WAJIB — dipakai baca tanda tangan dari aqwa)
php artisan storage:link

# 3. Migrasi database
php artisan migrate --force

# 4. Bersihkan & cache
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 5. Restart PHP
sudo systemctl reload php8.5-fpm 2>/dev/null || sudo systemctl reload php-fpm
```

### 5.1 Permission

```bash
sudo chown -R www-data:www-data storage bootstrap/cache public/assets/img
sudo chmod -R ug+rwX storage bootstrap/cache
sudo chmod -R ug+rwX public/assets/img
```

Folder yang **harus writable**:

- `public/assets/img/aqwa/members/` — foto member (diambil admin via kamera)
- `public/assets/img/artikel/` — gambar artikel
- `public/assets/img/lapangan/` — foto lapangan
- `storage/fonts/` — cache font dompdf
- `storage/logs/`
- `bootstrap/cache/`

---

## 6. Migrasi database

### 6.1 Migrasi baru (dari commit terakhir)

| File | Isi |
|---|---|
| `2026_12_10_000001_create_lapangan_blok_table` | Blok jadwal lapangan |
| `2026_12_10_000002_create_crm_tables` | Tabel CRM |
| `2026_12_10_000003_add_admin_fields` | Kolom admin (guard `hasColumn`) |

**Dijalankan dari project aqwa** (bukan dari sini):

| File | Isi |
|---|---|
| `0001_01_01_000021_add_promo_price_and_hero_url` | Kolom `promo_price`, `promo_starts_at` di `aq_mst_plans`; kolom `image_url` di `aq_mst_hero_slides`; **memindahkan data lama** |

> **Penting:** migrasi `000021` mengubah arti kolom harga. Sebelumnya
> `price` = harga promo dan `compare_price` = harga normal. Sesudahnya
> `price` = harga normal, `promo_price` = harga promo, `compare_price`
> dikosongkan. Migrasi ini **memindahkan data lama secara otomatis**, jadi
> jalankan `php artisan migrate --force` dari project aqwa sebelum mengubah
> paket lewat admin.

### 6.1g Batalkan pembayaran (salah verifikasi)

Kalau admin salah memverifikasi pembayaran, pesanan bisa dikembalikan ke
belum dibayar lewat panel **Batalkan pembayaran** di halaman detail pesanan.

**Yang dilakukan saat pembatalan:**

| Langkah | Efek |
|---|---|
| Baris pembayaran | Ditandai `void` (tidak dihapus, jejak tetap ada) |
| Membership dari pesanan itu | Status jadi `cancelled` |
| Dokumen transaksi | Dihapus |
| Pesanan | Kembali `unpaid`, `paid_total = 0` |
| Jejak | `cancelled_at`, `cancelled_by_name`, `cancel_reason` diisi |
| Telegram | Info ke grup admin (`order.cancelled`) |

**Ditolak kalau:**

- Pesanan belum punya pembayaran (`paid_total = 0` dan status bukan `paid`)
- Member sudah **check-in** memakai pesanan itu — kunjungannya sudah terpakai
- Alasan pembatalan kosong

**Migrasi:** `0001_01_01_000027_add_payment_cancellation` (project aqwa) —
menambah kolom `cancelled_at`, `cancelled_by_name`, `cancel_reason` di `aq_orders`.

```bash
cd /path/ke/aqwa && php artisan migrate --force
# Pastikan 0001_01_01_000027_add_payment_cancellation ... DONE
```

**Catatan:** setelah dibatalkan, pesanan bisa diverifikasi ulang seperti biasa.
Riwayat pembatalan tetap terlihat di panel (waktu, admin, alasan).

### 6.1f User group / role & permission

Akses admin tidak lagi hanya `is_admin` (1/0), tapi diatur lewat **role**
yang punya daftar **izin (permission)**.

**Tabel baru:**

| Tabel | Isi |
|---|---|
| `roles` | Role: `superadmin`, `admin_utama`, `admin_gym` (+ role buatan sendiri) |
| `permissions` | 14 izin, mis. `aqwa.presensi`, `aqwa.member`, `system.users` |
| `permission_role` | Relasi role ↔ izin |
| `users.role_id` | Role milik user (kolom `is_admin` tetap ada, disinkronkan) |

**Role bawaan:**

| Role | Izin |
|---|---|
| Superadmin | Semua (otomatis, tidak bisa diubah) |
| Admin Utama | Semua kecuali `system.users` |
| Admin Gym | `aqwa.dashboard`, `aqwa.presensi`, `aqwa.qr`, `aqwa.member` |

**Penugasan awal (dari migrasi):**

| Email | Role |
|---|---|
| `admin@sportainmentrabbani.id` | Superadmin |
| `Y20220510297@admin` | Admin Utama |
| `Y20240810638@admin` | Admin Utama |

**Halaman admin:** `/admin/role` (menu **User & Role** di grup Lainnya) —
hanya untuk pemegang izin `system.users`. Bisa membuat role baru, mengatur
centang izin per role, dan menugaskan role ke user.

**Cara kerja pembatasan:**

- Route diberi middleware `can.aqwa:<izin>`; tanpa izin → **403**.
- Menu di sidebar hanya tampil kalau user punya izinnya.
- Superadmin otomatis lolos semua pengecekan.

**Migrasi:** `2026_12_15_000001_create_roles_and_permissions`.

```bash
php artisan migrate --force
# Pastikan 2026_12_15_000001_create_roles_and_permissions ... DONE
```

> **Catatan:** user admin yang sudah ada otomatis diberi role **Admin Utama**
> supaya tidak kehilangan akses setelah rilis ini.

### 6.1e Referral & voucher personal

Halaman **AQWA → Pengaturan → Referral & Voucher** untuk:

| Bagian | Isi |
|---|---|
| Pengaturan | Saklar aktif, potongan %, maks potongan, masa berlaku, batas voucher aktif |
| Daftar referral | Siapa mengajak siapa, status, voucher yang terbit |
| Voucher referral | 30 voucher terbaru beserta status (aktif/dipakai/kedaluwarsa) |

Saat admin memverifikasi pembayaran, voucher referral untuk pengajak dibuat
otomatis (kalau order itu memakai kode referral).

**Tidak perlu migrasi di project ini** — tabel `aq_referrals` dan kolom baru
dibuat oleh migrasi `0001_01_01_000025_add_referrals` di project **aqwa**.

### 6.1d Pembayaran bertahap (split payment)

Panel **Verifikasi pembayaran** di halaman pesanan sekarang mendukung
**beberapa baris pembayaran** sekaligus. Admin bisa mencatat mis.
Rp200.000 tunai + Rp350.000 transfer dalam satu pesanan.

| Fitur | Keterangan |
|---|---|
| Tambah baris | Tombol **Tambah metode pembayaran** |
| Metode per baris | Pilih dari `aq_mst_payment_methods` |
| Nominal & tanggal per baris | Bisa berbeda tiap baris |
| Hapus baris | Tombol hapus, total dihitung ulang |
| Aktifkan sekarang | Centang untuk mengaktifkan membership walau belum penuh |
| Kelebihan bayar | Dicatat sebagai `overpaid`, tidak dikembalikan otomatis |

**Tidak perlu migrasi di project ini** — tabel `aq_order_payments` dan kolom
`paid_total` / `payment_status` dibuat oleh migrasi
`0001_01_01_000024_add_split_payments` di project **aqwa**.

Jalankan migrasi dari project aqwa lebih dulu, lalu `php artisan optimize:clear`
di sini.

### 6.1c Notifikasi Telegram (dari sisi admin)

Halaman **AQWA → Pengaturan → Notifikasi Telegram** dipakai untuk mengisi token
bot dan Chat ID grup. Semua nilai disimpan di `aq_settings` (tabel bersama),
jadi **tidak perlu deploy ulang** saat nilainya berubah.

| Key | Isi |
|---|---|
| `telegram_bot_token` | Token dari @BotFather |
| `telegram_admin_chat_id` | Group ID info operasional |
| `telegram_developer_chat_id` | Group ID error & log teknis |
| `telegram_admin_enabled` | Saklar kanal admin |
| `telegram_developer_enabled` | Saklar kanal developer |
| `telegram_error_alerts` | Kirim error aplikasi ke developer |

Dari sisi admin, pesan dikirim untuk:

| Event | Kanal |
|---|---|
| Verifikasi pembayaran (`order.paid`) | admin |
| Penolakan pesanan (`order.rejected`) | admin |
| Error server 5xx (`error`) | developer |

Validasi, 401, 403, dan 404 **tidak** dikirim supaya grup tidak banjir.

**Tidak perlu migrasi di project ini** — tabel `aq_telegram_logs` dan key
pengaturan dibuat oleh migrasi `0001_01_01_000023_add_telegram_notifications`
di project **aqwa**. Jalankan migrasi dari project aqwa lebih dulu.

**Tidak perlu worker queue** — pengiriman berjalan setelah response.

### 6.1b Fitur baru di rilis ini

| Fitur | File utama |
|---|---|
| Detail metode pembayaran di verifikasi | `app/Models/Aqwa/AqwaOrder.php` (`payment_method_detail`, `payment_method_label`), `resources/views/admin/aqwa/order/show.blade.php`, route `admin.aqwa.order.proof` |
| Harga promo berperiode | `app/Models/Aqwa/AqwaPlan.php` (`effective_price`, `is_promo_active`), `resources/views/admin/aqwa/plan/_form.blade.php` |
| Tanda tangan dari admin | `app/Http/Controllers/Admin/Aqwa/MemberController.php` (`uploadSignature`), route `admin.aqwa.member.signature`, canvas di `resources/views/admin/aqwa/member/show.blade.php` |
| URL gambar hero | `app/Models/Aqwa/AqwaHeroSlide.php` (`image_src`), `app/Http/Controllers/Admin/Aqwa/ContentController.php` |

**Tidak perlu migrasi di project ini** — semua kolom baru ada di tabel aqwa
yang dimigrasikan dari project aqwa.

### 6.1g Karyawan & KPK (Kredit Pembelanjaan Karyawan)

Menu baru di admin AQWA: **Pelanggan → Karyawan & KPK**.

**Isi halaman:**

| Bagian | Fungsi |
|---|---|
| Relasi NIK ↔ akun AQWA | Siapa saja pemakai satu NIK (maks 2 akun), status kontrak terkini dari HR |
| Pesanan KPK menunggu verifikasi | Daftar pesanan KPK yang belum lunas, langsung ke detail |
| Rekap KPK bulanan | Total per NIK untuk disetor ke HCD, bisa unduh CSV |

**Izin baru:** `aqwa.employee` (diberikan ke superadmin & admin utama).

**Wajib: koneksi database internal HR di `.env` production.**

```dotenv
DB_INTERNAL_CONNECTION=mysql
DB_INTERNAL_HOST=127.0.0.1
DB_INTERNAL_PORT=3306
DB_INTERNAL_DATABASE=sistem_sekolah_new
DB_INTERNAL_USERNAME=...
DB_INTERNAL_PASSWORD=...
```

Koneksi ini **hanya untuk baca**. Jangan pernah menjalankan
`migrate`/`db:wipe` dengan `--database=internal`.

Setelah mengubah `.env`:

```bash
php artisan config:clear
php artisan config:cache
```

**Tabel & kolom baru (dibuat oleh project aqwa):**

| Objek | Isi |
|---|---|
| `aq_employee_links` | Relasi NIK ↔ `aq_users.id`, hubungan (`self`/`family`), arsip nama & email |
| `aq_orders.employee_nik` | NIK karyawan untuk pesanan KPK |
| `aq_orders.employee_name` | Nama karyawan saat pesanan dibuat |
| `aq_orders.employee_email` | Email karyawan saat pesanan dibuat |
| `aq_orders.kpk_period` | Periode tagihan `YYYY-MM` untuk rekap HCD |
| `aq_mst_payment_methods` baris `kpk` | Metode pembayaran KPK |

**Alur singkat:**

1. Member masuk `/checkout`, isi NIK (mis. `Y20140310004`) di kolom kode voucher.
2. Sistem cek `hr_karyawan` (kontrak = 1) dan kuota 2 akun per NIK.
3. Paket otomatis pindah ke **1 Bulan**; KPK jadi satu-satunya metode pembayaran.
4. Member **mendeklarasikan hubungan** (diri sendiri / suami-istri / anak / orang tua /
   saudara / keluarga lainnya). Nama tidak ditanyakan — admin memakai nama akun.
5. Relasi berstatus **pending** sampai admin menyetujui di menu Karyawan & KPK.
6. Setelah "Buat Pesanan", member dapat halaman berisi QR + data pendaftaran
   (seperti bayar di tempat).
7. Email notifikasi dikirim ke email karyawan di `mst_email_karyawan`
   (kalau ada) sebagai proteksi penyalahgunaan NIK.
8. Admin menyetujui relasi, lalu memverifikasi pembayaran seperti biasa.
   **Verifikasi KPK diblokir selama relasi belum disetujui.**
9. Pesanan masuk rekap bulanan.

**Deklarasi hubungan (migration `0001_01_01_000030`):**

Sistem **tidak lagi menebak** karyawan/keluarga dari urutan pendaftaran.
Dulu akun pertama otomatis dicatat "karyawan", sehingga kalau istri mendaftar
lebih dulu, dia tercatat sebagai karyawan. Sekarang member menyatakan sendiri.

| Kolom `aq_employee_links` | Isi |
|---|---|
| `relation` | `self`, `spouse`, `child`, `parent`, `sibling`, `other` |
| `status` | `pending`, `approved`, `rejected` |
| `declared_name` | Nama akun AQWA (otomatis, bukan input member) |
| `name_match` | `exact` / `similar` / `different` untuk `self`; `NULL` untuk keluarga |
| `reviewed_at`, `reviewed_by`, `review_note` | Jejak persetujuan admin |

Member **tidak** diminta mengisi nama. Admin memverifikasi memakai nama akun
AQWA yang sudah ada. Untuk hubungan "diri sendiri", nama akun dibandingkan
otomatis dengan `hr_karyawan.nama` sebagai sinyal tambahan.

`name_match` hanya **alat bantu admin**, bukan keputusan otomatis. Untuk
hubungan keluarga nilainya `NULL` ("Tidak relevan") karena nama keluarga
pasti berbeda dari nama karyawan. Admin tetap yang menyetujui. Relasi yang
ditolak **tidak** memakan kuota 2 akun.

**Perpanjangan bulan berikutnya:**

Member yang sudah punya akun tinggal buka **Member → KPK Karyawan** untuk
melihat status relasinya, lalu klik **Perpanjang / Beli Paket**. Checkout
dengan NIK yang sama tidak menambah kuota dan tidak mengulang deklarasi.
Kalau relasinya masih pending, pesanan tetap bisa dibuat tapi menunggu
persetujuan admin sebelum bisa diverifikasi.

**Penting:** hanya pesanan berstatus **lunas** yang boleh dipotong dari gaji.
Rekap menampilkan kolom Lunas dan Belum supaya HCD tidak salah potong.

### 6.2 Migrasi lama yang tabelnya sudah ada

**Sudah diperbaiki di rilis ini.** Empat migrasi bawaan Laravel berikut
sebelumnya memakai `Schema::create` tanpa pengecekan, sehingga
`php artisan migrate --force` gagal dengan `Table already exists` karena
tabelnya sudah dibuat oleh versi Laravel 8 sebelumnya:

| Migrasi | Tabel |
|---|---|
| `2014_10_12_000000_create_users_table` | `users` |
| `2014_10_12_100000_create_password_resets_table` | `password_resets` |
| `2019_08_19_000000_create_failed_jobs_table` | `failed_jobs` |
| `2019_12_14_000001_create_personal_access_tokens_table` | `personal_access_tokens` |

Sekarang semuanya dibungkus `Schema::hasTable()` dan aman dijalankan. Tidak
ada langkah manual yang diperlukan — cukup `php artisan migrate --force`.

### 6.3 Backup sebelum migrate

```bash
mysqldump -u USER -p u2989710_sportr > ~/backup_sportainment_$(date +%Y%m%d_%H%M).sql
```

### 6.4 Migrasi pembersih foto member (rilis terbaru)

Ada data lama di `aq_users` yang menyimpan `member_photo_path` menunjuk ke file
tanda tangan. Akibatnya presensi admin menampilkan tanda tangan sebagai foto
member.

Migrasi ini ada di **aqwa-stagging**:

```bash
cd /var/www/aqwa.sportainmentrabbani.id
php artisan migrate --path=database/migrations/0001_01_01_000020_clean_invalid_member_photos.php --force
```

Migrasi ini **hanya** mengosongkan baris yang `member_photo_path`-nya identik
dengan `signature_path`. Foto member yang valid tidak disentuh.

> **Jangan** mengubah migrasi ini agar mengecek keberadaan file. Foto member
> disimpan di `public/assets/img/aqwa/members/` milik project **sportainment**,
> jadi kalau dicek dari sisi aqwa semua foto valid akan dianggap hilang.

Setelah migrasi, admin perlu mengunggah ulang foto member yang terdampak lewat
`/admin/aqwa/member/{id}`.

---

## 7. Akun admin

Modul `/admin/aqwa` dilindungi middleware `EnsureAdmin` yang mengecek
`users.is_admin = 1`.

Buat/ubah admin:

```bash
php artisan tinker
```

```php
App\Models\User::where('email', 'admin@gmail.com')->update(['is_admin' => 1]);
```

Atau lewat SQL:

```sql
UPDATE users SET is_admin = 1 WHERE email = 'admin@gmail.com';
```

> `DatabaseSeeder` di project ini **kosong** (tidak membuat user apa pun).
> Tidak perlu `db:seed`.

---

## 8. Cek berhasil

```bash
php artisan --version
# Laravel Framework 13.x

php artisan route:list --except-vendor | tail -3
# Showing [145] routes

php artisan migrate:status
# Tidak ada Pending
```

Buka browser (butuh login sebagai admin):

| URL | Harus |
|---|---|
| `https://sportainmentrabbani.id/admin` | Dashboard Sportainment |
| `/admin/aqwa` | Dashboard AQWA |
| `/admin/aqwa/pesanan` | Daftar pesanan + tombol verifikasi |
| `/admin/aqwa/member` | Daftar member + foto |
| `/admin/aqwa/presensi` | Scan QR + lookup member |
| `/admin/aqwa/qr-lokasi` | Poster QR gym |
| `/admin/aqwa/dokumen/{id}/unduh` | PDF surat pernyataan terunduh |

### 8.1 Cek PDF dari admin

```bash
php artisan tinker
```

```php
$u = App\Models\Aqwa\AqwaUser::whereNotNull('signature_path')->first();
$d = App\Models\Aqwa\AqwaMemberDocument::where('user_id', $u->id)->first();
$pdf = app(App\Services\Aqwa\AqwaMemberDocumentPdfService::class)->pdf($u, $d);
$pdf->save(storage_path('app/cek.pdf'));
```

Buka `storage/app/cek.pdf` — harus 4 halaman, font Cambria, tanggal Indonesia.

### 8.2 Cek gambar lintas project

```bash
php artisan tinker
```

```php
$u = App\Models\Aqwa\AqwaUser::whereNotNull('signature_path')->first();
echo $u->signatureImageUrl();   // harus URL yang bisa dibuka
```

Kalau `null` atau 404 → isi `AQWA_SIBLING_PATH` di `.env`, lalu
`php artisan config:cache`.

---

## 9. Kalau error

| Error | Penyebab | Perbaikan |
|---|---|---|
| `Class "Dompdf\..." not found` | `composer install` belum jalan | `composer install --no-dev` |
| PDF kosong / font salah | `storage/fonts` tidak writable | `chmod -R ug+rwX storage` |
| `fwrite(): Argument #1 must be of type resource, false given` | `storage/fonts` belum ada | Sudah ditangani otomatis; kalau masih muncul, `mkdir -p storage/fonts && chmod 775 storage/fonts` |
| PDF pakai font fallback | Font Cambria tidak ada | Salin `public/assets/fonts/` dari aqwa |
| Tanggal mundur 7 jam | `APP_TIMEZONE` belum diisi | Set `APP_TIMEZONE=Asia/Jakarta` |
| Nama bulan Inggris | `APP_LOCALE` belum diisi | Set `APP_LOCALE=id` |
| Tanda tangan 404 di admin | `public/storage` belum ada | `php artisan storage:link` |
| Tanda tangan tetap 404 | Path sibling beda | Isi `AQWA_SIBLING_PATH` di `.env` |
| Foto member tidak bisa diupload | Folder tidak writable | `chmod -R ug+rwX public/assets/img` |
| `Table 'users' already exists` | Migrasi lama tanpa guard | Sudah diperbaiki di rilis ini; lihat **6.2** |
| QR poster tidak muncul | `gd` tanpa WebP | Install `php-gd` dengan WebP |
| Kamera tidak terbuka / tidak ada prompt izin | `Permissions-Policy: camera=()` dari **nginx** (bukan Cloudflare, bukan `.htaccess`) | Lihat bagian **1.3** — ubah `add_header` di nginx atau pakai Cloudflare Transform Rule |
| `navigator.permissions.query({name:'camera'})` → `denied` tanpa prompt | Blokir dari server, bukan dari pengguna | Lihat bagian **1.3** |
| Foto member tidak muncul di presensi | `member_photo_path` menunjuk file salah | Jalankan migrasi **6.4**, lalu unggah ulang foto |
| Pencarian presensi kosong di production | Kode member tidak ada di `aq_memberships` | Sudah diperbaiki: lookup juga membaca `aq_users.member_code`, nama, telepon |
| **Semua** pencarian / filter / pagination kosong di production | `QUERY_STRING` berisi path + query | Lihat bagian **1.2b** — pastikan `bootstrap/fix-query-string.php` dan `public/index.php` ter-upload |
| `?q=AQW...` gagal tapi `?x=1&q=AQW...` berhasil | Gejala khas bug `QUERY_STRING` di atas | Lihat bagian **1.2b** |
| Lampiran PDF tanpa latar | `letterhead-lampiran.jpg` tidak ter-deploy | Salin `public/assets/img/letterhead-lampiran.jpg` |
| Harga promo tidak dipakai | Migrasi `000021` belum jalan di project aqwa | `cd` ke project aqwa, `php artisan migrate --force` |
| Harga tampil dobel / salah coret | Data lama belum dipindah | Jalankan migrasi `000021` (memindahkan otomatis) |
| Gambar hero tidak berubah di aqwa | `image_url` kosong | Upload ulang dari admin, atau isi `image_url` di `aq_mst_hero_slides` |
| Bukti transfer 404 di admin | File ada di project aqwa dan `AQWA_PUBLIC_URL` salah | Periksa `AQWA_PUBLIC_URL` di `.env` |
| Menu Notifikasi Telegram error | Migrasi `000023` belum jalan di project aqwa | `cd` ke aqwa, `php artisan migrate --force` |
| Telegram tidak terkirim | Token/chat ID kosong | Isi di halaman Notifikasi Telegram, lihat **6.1c** |
| Form pembayaran bertahap tidak muncul | Migrasi `000024` belum jalan di project aqwa | `cd` ke aqwa, `php artisan migrate --force`, lihat **6.1d** |
| Total pembayaran tidak terhitung | Kolom `paid_total` belum ada | Jalankan migrasi `000024` |
| Menu Referral error | Migrasi `000025` belum jalan di project aqwa | `cd` ke aqwa, `php artisan migrate --force` |
| Menu hilang setelah rilis role | User belum punya role | Buka `/admin/role`, tugaskan role |
| 403 di semua menu admin | Role tidak punya izin yang sesuai | Atur izin role di `/admin/role` |
| Tidak bisa buka `/admin/role` | Hanya pemegang `system.users` | Login sebagai superadmin |
| Tombol "Batalkan pembayaran" tidak muncul | Pesanan belum punya pembayaran | Cek `paid_total` pesanan |
| Pembatalan ditolak "sudah check-in" | Member sudah memakai pesanan untuk masuk | Sesuaikan manual bila memang perlu |
| 403 di `/admin/aqwa` | `is_admin` bukan 1 | Lihat bagian **7** |
| 500 di semua halaman | Cache lama | `php artisan optimize:clear` |

---

## 10. Rollback

```bash
cd /var/www/gnigats.sportainmentrabbani.id
git log --oneline -5
git checkout <commit-lama>
composer install --no-dev --optimize-autoloader
php artisan optimize:clear
```

Database:

```bash
mysql -u USER -p u2989710_sportr < ~/backup_sportainment_YYYYMMDD_HHMM.sql
```

---

## 11. Ringkasan 1 baris

```bash
cd /var/www/gnigats.sportainmentrabbani.id && composer install --no-dev --optimize-autoloader --no-interaction && php artisan storage:link && php artisan migrate --force && php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache && php artisan --version
```
