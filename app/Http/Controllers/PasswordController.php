<?php

namespace App\Http\Controllers;

use App\Mail\SportainmentResetPasswordMail;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Ganti password (dari dalam akun) dan lupa password (lewat email).
 *
 * Memakai password broker bawaan Laravel dengan tabel password_resets
 * (lihat config/auth.php).
 */
class PasswordController extends Controller
{
    /* ==================================================================
     | GANTI PASSWORD (sudah login)
     | ================================================================== */

    public function showChange(): View
    {
        return view('profile.password');
    }

    public function change(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'current_password.required' => 'Password saat ini wajib diisi.',
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password baru minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $user = $request->user();

        if (! Hash::check($data['current_password'], $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => 'Password saat ini salah.',
            ]);
        }

        if (Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'password' => 'Password baru harus berbeda dari password saat ini.',
            ]);
        }

        // Tulis langsung supaya tidak terkena cast 'hashed' (yang akan
        // meng-hash ulang nilai yang sudah di-hash).
        $update = ['password' => Hash::make($data['password'])];

        // Tabel users versi lama tidak punya remember_token. Sertakan hanya
        // kalau kolomnya ada, supaya sesi lain tetap ikut keluar.
        if (\Illuminate\Support\Facades\Schema::hasColumn('users', 'remember_token')) {
            $update['remember_token'] = Str::random(60);
        }

        DB::table('users')->where('id', $user->id)->update($update);

        // Sesi lain ikut keluar karena remember_token berubah.
        $request->session()->regenerate();

        return back()->with('success', 'Password berhasil diubah. Gunakan password baru saat login berikutnya.');
    }

    /* ==================================================================
     | LUPA PASSWORD (belum login)
     | ================================================================== */

    public function showRequest(): View
    {
        return view('auth.forgot-password');
    }

    public function sendLink(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'email', 'max:150'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
        ]);

        $email = Str::lower(trim((string) $request->input('email')));
        $user = User::whereRaw('LOWER(email) = ?', [$email])->first();

        // Pesan selalu sama, baik email terdaftar maupun tidak, supaya orang
        // tidak bisa menebak email mana yang punya akun.
        $generic = 'Kalau email itu terdaftar, kami sudah mengirim tautan untuk mengatur ulang password. Cek kotak masuk dan folder spam.';

        if (! $user) {
            return back()->withInput()->with('status', $generic);
        }

        $token = Password::broker()->createToken($user);

        $url = route('password.reset', [
            'token' => $token,
            'email' => $user->email,
        ]);

        try {
            Mail::to($user->email)->send(new SportainmentResetPasswordMail($user, $url));
        } catch (Throwable $e) {
            \Log::error('Email reset password gagal', [
                'user_id' => $user->id,
                'error' => $e->getMessage(),
            ]);

            return back()->withInput()->with(
                'error',
                'Email gagal dikirim. Coba lagi beberapa saat, atau hubungi admin lewat WhatsApp 0851-7537-5475.'
            );
        }

        return back()->with('status', $generic);
    }

    public function showReset(Request $request, string $token): View|RedirectResponse
    {
        $email = (string) $request->query('email', '');

        if ($email === '') {
            return redirect()->route('password.request')
                ->with('error', 'Tautan tidak lengkap. Masukkan email kamu untuk meminta tautan baru.');
        }

        return view('auth.reset-password', [
            'token' => $token,
            'email' => $email,
        ]);
    }

    public function reset(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:150'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password.required' => 'Password baru wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $status = Password::broker()->reset(
            [
                'email' => $data['email'],
                'password' => $data['password'],
                'password_confirmation' => $request->input('password_confirmation'),
                'token' => $data['token'],
            ],
            function (User $user, string $password): void {
                $update = ['password' => Hash::make($password)];

                if (\Illuminate\Support\Facades\Schema::hasColumn('users', 'remember_token')) {
                    $update['remember_token'] = Str::random(60);
                }

                DB::table('users')->where('id', $user->id)->update($update);
            }
        );

        if ($status === Password::PASSWORD_RESET) {
            return redirect()->route('login')
                ->with('status', 'Password berhasil diubah. Silakan masuk dengan password baru.');
        }

        throw ValidationException::withMessages([
            'email' => [match ($status) {
                Password::INVALID_TOKEN => 'Tautan reset sudah kedaluwarsa atau tidak valid. Minta tautan baru.',
                Password::INVALID_USER => 'Email tidak terdaftar.',
                default => 'Gagal mengatur ulang password. Coba lagi.',
            }],
        ]);
    }
}
