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
