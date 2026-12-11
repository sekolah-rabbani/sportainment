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

### 6.2 Migrasi lama yang tabelnya sudah ada

Empat migrasi berikut **Pending** tapi tabelnya sudah ada di database
(dibuat oleh versi Laravel 8 sebelumnya). **Jangan** dijalankan:

| Migrasi | Tabel |
|---|---|
| `2014_10_12_000000_create_users_table` | `users` |
| `2014_10_12_100000_create_password_resets_table` | `password_resets` |
| `2019_08_19_000000_create_failed_jobs_table` | `failed_jobs` |
| `2019_12_14_000001_create_personal_access_tokens_table` | `personal_access_tokens` |

Tandai sebagai sudah jalan:

```bash
php artisan tinker
```

```php
DB::table('migrations')->insert([
    ['migration' => '2014_10_12_000000_create_users_table', 'batch' => 1],
    ['migration' => '2014_10_12_100000_create_password_resets_table', 'batch' => 1],
    ['migration' => '2019_08_19_000000_create_failed_jobs_table', 'batch' => 1],
    ['migration' => '2019_12_14_000001_create_personal_access_tokens_table', 'batch' => 1],
]);
```

> Cek dulu: `php artisan migrate:status`

### 6.3 Backup sebelum migrate

```bash
mysqldump -u USER -p u2989710_sportr > ~/backup_sportainment_$(date +%Y%m%d_%H%M).sql
```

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
| `Table 'users' already exists` | Migrasi lama tanpa guard | Lihat bagian **6.2** |
| QR poster tidak muncul | `gd` tanpa WebP | Install `php-gd` dengan WebP |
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
