<?php

namespace App\Services\Aqwa;

use App\Models\Aqwa\AqwaUser;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Throwable;

/**
 * Pembuatan akun AQWA oleh admin.
 *
 * Alur:
 *  1. Admin mengisi nama, email, nomor HP, kategori.
 *  2. Sistem membuat akun dengan password acak (tidak diketahui siapa pun).
 *  3. Sistem mengirim tautan "atur password" ke email user.
 *  4. User membuka tautan, menentukan password sendiri.
 *
 * Kalau email gagal terkirim, akun tetap dibuat dan admin bisa mengirim
 * ulang tautan dari halaman detail akun.
 */
class AqwaAccountService
{
    /**
     * Buat akun baru dan kirim tautan pengaturan password.
     *
     * @param  array{name: string, email: string, phone?: ?string, gender: string}  $data
     * @return array{user: AqwaUser, invite_sent: bool}
     */
    public function createByAdmin(array $data, bool $sendInvite = true, ?string $by = null): array
    {
        $user = AqwaUser::create([
            'name' => $data['name'],
            'email' => Str::lower(trim((string) $data['email'])),
            'phone' => $data['phone'] ?? null,
            'gender' => $data['gender'],
            // Password acak: tidak ada yang tahu, user wajib set sendiri.
            'password' => Hash::make(Str::random(40)),
            'password_set_at' => null,
            'created_by_admin' => $by,
        ]);

        $sent = $sendInvite ? $this->sendPasswordSetupLink($user, $by) : false;

        return ['user' => $user, 'invite_sent' => $sent];
    }

    /**
     * Kirim tautan pengaturan password ke email user.
     *
     * Memakai password broker Laravel (tabel aq_password_reset_tokens),
     * jadi tautannya sama dengan alur "lupa password" di project aqwa.
     */
    public function sendPasswordSetupLink(AqwaUser $user, ?string $by = null): bool
    {
        $email = trim((string) $user->email);

        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Log::info('Tautan atur password dilewati: email tidak valid', ['user_id' => $user->id]);

            return false;
        }

        try {
            $token = Password::broker('aq_users')->createToken($user);

            $url = rtrim((string) config('aqwa.public_url', 'https://aqwa.sportainmentrabbani.id'), '/')
                .'/reset-password/'.$token
                .'?email='.urlencode($user->email);

            $sent = app(AqwaMailService::class)->send(
                $user,
                new \App\Mail\AqwaAccountInviteMail($user, $url, $by),
                'account-invite',
            );

            if ($sent) {
                $user->update(['invite_sent_at' => now()]);
            }

            return (bool) $sent;
        } catch (Throwable $e) {
            Log::warning('Gagal mengirim tautan atur password', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }
}
