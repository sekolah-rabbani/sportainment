<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Backfill aq_users.password_set_at untuk akun yang password-nya sudah diisi
 * lewat jalur yang belum mengisi kolom ini.
 *
 * Sebelum perbaikan, jalur berikut menulis password tanpa password_set_at:
 *  - registrasi mandiri (RegisterController)
 *  - pembuatan akun saat checkout (CheckoutController)
 *  - reset password lewat email (PasswordResetController)
 *  - ganti password di halaman profil member (ProfileController)
 *  - reset password oleh admin di halaman member (MemberController)
 *
 * Akibatnya akun-akun itu tampil "Belum set password" di halaman Semua Akun
 * padahal password-nya sudah terisi dan bisa dipakai login.
 *
 * Akun yang dibuatkan admin (created_by_admin terisi) sengaja TIDAK diisi:
 * password-nya acak dan user memang belum pernah menentukan sendiri.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('aq_users', 'password_set_at')) {
            return;
        }

        DB::table('aq_users')
            ->whereNull('password_set_at')
            ->whereNotNull('password')
            ->where('password', '!=', '')
            ->whereNull('created_by_admin')
            ->orderBy('id')
            ->chunkById(200, function ($rows) {
                foreach ($rows as $row) {
                    DB::table('aq_users')
                        ->where('id', $row->id)
                        ->update(['password_set_at' => $row->created_at ?? now()]);
                }
            });
    }

    public function down(): void
    {
        // Tidak ada yang perlu dibatalkan: data ini memang seharusnya terisi.
    }
};
