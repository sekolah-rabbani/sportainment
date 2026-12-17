<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

/*
|--------------------------------------------------------------------------
| Console Routes
|--------------------------------------------------------------------------
|
| This file is where you may define all of your Closure based console
| commands. Each Closure is bound to a command instance allowing a
| simple approach to interacting with each command's IO methods.
|
*/

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
|--------------------------------------------------------------------------
| Atur ulang password admin
|--------------------------------------------------------------------------
|
| Dipakai kalau password admin tidak diketahui (mis. setelah login lama
| yang tidak memverifikasi password). Hanya mengubah akun dengan is_admin = 1.
|
|   php artisan admin:password admin@gmail.com "PasswordBaru123"
|
*/
Artisan::command('admin:password {email} {password}', function (string $email, string $password) {
    $user = \App\Models\User::where('email', $email)->first();

    if (! $user) {
        $this->error("Akun dengan email {$email} tidak ditemukan.");

        return 1;
    }

    if ((int) $user->is_admin !== 1) {
        $this->error("Akun {$email} bukan admin (is_admin = 0). Dibatalkan.");

        return 1;
    }

    if (strlen($password) < 8) {
        $this->error('Password minimal 8 karakter.');

        return 1;
    }

    // Tulis langsung ke kolom password supaya tidak terkena cast 'hashed'
    // yang akan meng-hash ulang nilai yang sudah di-hash.
    \Illuminate\Support\Facades\DB::table('users')
        ->where('id', $user->id)
        ->update(['password' => \Illuminate\Support\Facades\Hash::make($password)]);

    $this->info("Password admin {$email} berhasil diubah.");

    return 0;
})->purpose('Atur ulang password akun admin Sportainment');

/*
|--------------------------------------------------------------------------
| Diagnosa SMTP
|--------------------------------------------------------------------------
|
| Membantu memastikan apakah kegagalan email disebabkan konfigurasi atau
| jaringan. Banyak jaringan kantor/ISP memblokir port 25/465/587, sehingga
| email gagal walau kredensial benar.
|
|   php artisan mail:diagnose
|   php artisan mail:diagnose --to=alamat@email.com
|
*/
Artisan::command('mail:diagnose {--to=}', function () {
    $host = (string) config('mail.mailers.smtp.host');
    $port = (int) config('mail.mailers.smtp.port');
    $enc = config('mail.mailers.smtp.encryption');
    $user = (string) config('mail.mailers.smtp.username');

    $this->line('Konfigurasi:');
    $this->line('  mailer     : '.config('mail.default'));
    $this->line('  host       : '.$host.':'.$port);
    $this->line('  encryption : '.($enc ?: '(kosong)'));
    $this->line('  username   : '.($user !== '' ? $user : '(kosong)'));
    $this->line('  from       : '.config('mail.from.address'));
    $this->newLine();

    // 1. Cek TCP ke host:port.
    $this->line('1. Uji koneksi TCP ke '.$host.':'.$port.' ...');
    $t0 = microtime(true);
    $ok = false;

    try {
        $socket = @fsockopen($host, $port, $errno, $errstr, 10);
        $ok = $socket !== false;

        if ($ok) {
            fclose($socket);
        } else {
            $this->error('   GAGAL: '.$errstr.' (errno '.$errno.')');
        }
    } catch (\Throwable $e) {
        $this->error('   GAGAL: '.$e->getMessage());
    }

    $elapsed = round(microtime(true) - $t0, 2);

    if ($ok) {
        $this->info('   OK ('.$elapsed.'s) — port terbuka.');
    } else {
        $this->newLine();
        $this->warn('   Port '.$port.' tidak bisa dijangkau dari jaringan ini.');
        $this->line('   Kemungkinan penyebab:');
        $this->line('   - Router/ISP memblokir port SMTP (25/465/587) — paling umum');
        $this->line('   - Firewall kantor/sekolah');
        $this->line('   - Server SMTP sedang down');
        $this->newLine();
        $this->line('   Solusi:');
        $this->line('   - Pakai jaringan lain (tethering HP) untuk menguji');
        $this->line('   - Set MAIL_MAILER=log di .env untuk uji lokal tanpa kirim');
        $this->line('   - Pakai provider SMTP yang mendukung port 443 (Mailgun/SendGrid)');
        $this->newLine();
        $this->line('   Catatan: di server production biasanya port ini terbuka.');

        return 1;
    }

    // 2. Kirim email uji kalau diminta.
    $to = (string) $this->option('to');

    if ($to === '') {
        $this->newLine();
        $this->line('2. Kirim email uji: tambahkan --to=alamat@email.com');

        return 0;
    }

    $this->newLine();
    $this->line('2. Mengirim email uji ke '.$to.' ...');

    try {
        \Illuminate\Support\Facades\Mail::raw(
            'Email uji dari '.config('app.name').' pada '.now('Asia/Jakarta')->translatedFormat('d F Y, H:i').' WIB.',
            function ($m) use ($to) {
                $m->to($to)->subject('Uji SMTP '.config('app.name'));
            }
        );

        $this->info('   BERHASIL terkirim.');

        return 0;
    } catch (\Throwable $e) {
        $this->error('   GAGAL: '.$e->getMessage());

        return 1;
    }
})->purpose('Diagnosa konfigurasi dan koneksi SMTP');
