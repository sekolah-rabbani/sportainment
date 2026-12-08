# DEPLOY — Laravel 13

Server: `/var/www/gnigats.sportainmentrabbani.id`
Jenkins user: `jenkins`
PHP: 8.5.13

**Commit target (main = gnigats):** `627625c`

---

## 0. CEK DULU: server sudah sinkron atau belum?

Jalankan di server:

```bash
cd /var/www/gnigats.sportainmentrabbani.id
git log -1 --format="%h %s"
```

**Baca hasilnya:**

| Hasil | Arti |
|---|---|
| `627625c Merge main into gnigats...` | ✅ **Sudah sinkron** — lanjut ke bagian B |
| `6ee7149 Migrate Laravel 8 to Laravel 13...` | ⚠️ Baru versi `gnigats` lama — belum ada merge |
| `97889cb Dari server` | ❌ Masih `main` lama (Laravel 8) — belum ter-update |
| `fatal: not a git repository` | ❌ Folder bukan git repo — Jenkins deploy lewat rsync saja |

### 0.1 Cek isi file, bukan cuma commit

Commit hash bisa sama tapi file belum ter-update (rsync gagal). Cek isi nyata:

```bash
cd /var/www/gnigats.sportainmentrabbani.id

# Harus ^13.0 (bukan ^8.75)
grep '"laravel/framework"' composer.json

# Harus ada (bukan "nette/schema v1.2.5")
grep -A2 '"name": "nette/schema"' composer.lock | head -3

# Harus ada handleRequest (bukan Contracts\Http\Kernel)
grep -c "handleRequest" index.php

# Harus ada (file baru Laravel 11+)
ls bootstrap/providers.php vite.config.js
```

**Semua harus benar:**

| Cek | Nilai benar |
|---|---|
| `composer.json` | `"laravel/framework": "^13.0"` |
| `composer.lock` nette/schema | `v1.4.0` |
| `index.php` | `handleRequest` = 1 |
| `bootstrap/providers.php` | ada |
| `vite.config.js` | ada |

Kalau ada yang salah → **rsync Jenkins belum berhasil**. Ulangi **A1** lalu rebuild Jenkins.

### 0.2 Bandingkan dengan GitHub

```bash
cd /var/www/gnigats.sportainmentrabbani.id
git fetch origin
git rev-parse HEAD origin/main origin/gnigats
```

Harus **3 hash sama**: `627625ccfe0acb69392321751fa661b6db3821d4`

Kalau `HEAD` beda → server belum ter-update.

---

## A. SEKALI SAJA (setup awal)

### A1. Perbaiki permission (biar Jenkins bisa rsync)

```bash
sudo chown -R jenkins:www-data /var/www/gnigats.sportainmentrabbani.id
sudo chmod -R ug+rwX /var/www/gnigats.sportainmentrabbani.id
```

Test:

```bash
sudo -u jenkins touch /var/www/gnigats.sportainmentrabbani.id/config/.t \
  && echo OK && rm /var/www/gnigats.sportainmentrabbani.id/config/.t
```

Harus keluar `OK`. Kalau tidak, Jenkins akan gagal `Permission denied`.

### A2. Pastikan `.env` ada di server

`.env` tidak ikut git. Cek:

```bash
cd /var/www/gnigats.sportainmentrabbani.id
ls -l .env
```

Kalau belum ada, buat dari `.env.example` lalu isi:

```bash
cp .env.example .env
nano .env
```

**Wajib benar:**

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_KEY=base64:...          # PAKAI KEY LAMA, jangan generate baru
APP_URL=https://sportainmentrabbani.id

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=u2989710_sportr
DB_USERNAME=...
DB_PASSWORD=...

CACHE_STORE=file            # BUKAN CACHE_DRIVER
FILESYSTEM_DISK=local       # BUKAN FILESYSTEM_DRIVER
BROADCAST_CONNECTION=log    # BUKAN BROADCAST_DRIVER
SESSION_DRIVER=file
QUEUE_CONNECTION=sync
```

> Nama variabel lama (`CACHE_DRIVER`, `FILESYSTEM_DRIVER`, `BROADCAST_DRIVER`, `MIX_*`) **diabaikan** Laravel 13.

### A3. Cek path `index.php`

`index.php` di root merujuk folder `../sportainmentrabbani.id/`. Folder server Anda `gnigats.sportainmentrabbani.id`.

```bash
grep -n "sportainmentrabbani" /var/www/gnigats.sportainmentrabbani.id/index.php
```

Kalau hasilnya `../sportainmentrabbani.id/` **dan** folder itu tidak ada:

```bash
ls -d /var/www/sportainmentrabbani.id 2>/dev/null || echo "TIDAK ADA"
```

→ Ganti 3 baris path di `index.php` jadi `../gnigats.sportainmentrabbani.id/`:

```bash
cd /var/www/gnigats.sportainmentrabbani.id
sed -i "s|\.\./sportainmentrabbani\.id/|../gnigats.sportainmentrabbani.id/|g" index.php
grep -n "gnigats.sportainmentrabbani" index.php
```

> Kalau docroot ternyata `public/`, `index.php` root tidak dipakai — lewati langkah ini.

---

## B. SETIAP KALI DEPLOY

Jalankan setelah Jenkins selesai (build harus **SUCCESS**, bukan FAILURE):

```bash
cd /var/www/gnigats.sportainmentrabbani.id

composer install --no-dev --optimize-autoloader --no-interaction
php artisan migrate --force
php artisan optimize:clear
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

Kalau `storage:link` belum pernah dibuat:

```bash
php artisan storage:link
```

Restart PHP:

```bash
sudo systemctl reload php8.5-fpm 2>/dev/null || sudo systemctl reload php-fpm 2>/dev/null || sudo systemctl reload apache2
```

---

## C. CEK BERHASIL

```bash
cd /var/www/gnigats.sportainmentrabbani.id
php artisan --version
```

Harus: `Laravel Framework 13.45.0`

```bash
php artisan route:list --except-vendor | tail -3
```

Harus: `Showing [31] routes`

Buka browser:

| URL | Harus |
|---|---|
| `https://sportainmentrabbani.id/` | tampil normal |
| `https://sportainmentrabbani.id/login` | form login |
| `https://sportainmentrabbani.id/up` | 200 OK |

Kalau error, lihat log:

```bash
tail -50 storage/logs/laravel.log
```

---

## D. KALAU ERROR

| Error | Perbaikan |
|---|---|
| rsync `Permission denied (13)` | Ulangi **A1** |
| `Your lock file does not contain a compatible set of packages` | rsync belum berhasil. Cek `git log -1` di server, lalu ulangi **A1** + build Jenkins |
| `nette/schema requires php 7.1 - 8.3` | Sama — `composer.lock` server masih lama. Pastikan rsync sukses |
| `could not find driver` | `sudo apt install php8.5-mysql` lalu restart PHP |
| `No application encryption key` | Isi `APP_KEY` di `.env` (pakai key lama) |
| 500 di semua halaman | `APP_DEBUG=true` sementara, cek log, lalu balikkan ke `false` |
| `Class "App\Http\Kernel" not found` | `php artisan optimize:clear` |
| Asset/CSS tidak muncul | Cek **A3** (path `index.php`) |
| Session hilang terus | `chmod -R ug+rwX storage bootstrap/cache` |

---

## E. ROLLBACK

```bash
cd /var/www/gnigats.sportainmentrabbani.id
git log --oneline -5
git checkout <commit-lama>
composer install --no-dev --optimize-autoloader
php artisan optimize:clear
```

Database (kalau perlu):

```bash
mysql -u USER -p u2989710_sportr < ~/backup_db_YYYYMMDD.sql
```

---

## Ringkasan 1 baris

```bash
cd /var/www/gnigats.sportainmentrabbani.id && composer install --no-dev --optimize-autoloader --no-interaction && php artisan migrate --force && php artisan optimize:clear && php artisan config:cache && php artisan route:cache && php artisan view:cache && php artisan --version
```
