<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

/**
 * Halaman "sedang disiapkan" untuk publik + pintu masuk admin.
 *
 * Publik melihat halaman maintenance. Admin bisa masuk lewat tautan kecil
 * di bagian bawah, dan hanya akun dengan is_admin = 1 yang diterima.
 */
class MaintenanceController extends Controller
{
    /**
     * Halaman maintenance untuk pengunjung.
     */
    public function index(): View
    {
        return view('maintenance.index');
    }

    /**
     * Form login khusus admin.
     */
    public function showLogin(): View|RedirectResponse
    {
        // Sudah login sebagai admin? Langsung ke dashboard.
        if (auth()->check() && (int) auth()->user()->is_admin === 1) {
            return redirect()->route('admin.dashboard');
        }

        return view('maintenance.login');
    }

    /**
     * Proses login admin.
     */
    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Password wajib diisi.',
        ]);

        $user = \App\Models\User::where('email', $data['email'])->first();

        // Pesan sengaja dibuat umum supaya tidak membocorkan email mana
        // yang terdaftar.
        $invalid = ValidationException::withMessages([
            'email' => 'Email atau password salah.',
        ]);

        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw $invalid;
        }

        // Hanya admin yang boleh masuk lewat pintu ini.
        if ((int) $user->is_admin !== 1) {
            throw ValidationException::withMessages([
                'email' => 'Akun ini bukan admin. Halaman ini hanya untuk admin Sportainment.',
            ]);
        }

        Auth::login($user, $request->boolean('remember'));
        $request->session()->regenerate();

        return redirect()->intended(route('admin.dashboard'));
    }
}
