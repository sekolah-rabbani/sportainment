<?php

use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
| Halaman login publik dialihkan ke halaman "under maintenance" karena
| pendaftaran/booking sedang ditutup sementara. Halaman publik lain tetap
| berjalan normal supaya informasi Sportainment tetap bisa diakses.
|
| Admin masuk lewat /admin-login (lihat routes/web.php).
| Untuk membuka login kembali, pulihkan dua route di bawah.
*/
Route::middleware(['guest'])->group(function () {
    // Halaman login dialihkan ke maintenance, tapi nama route 'login' tetap
    // ada supaya tautan "Masuk" di header situs tidak error.
    Route::get('/login', fn () => redirect()->route('maintenance.index'))->name('login');
    Route::post('login', fn () => redirect()->route('maintenance.index'))->name('login.post');

    Route::get('register', [UserController::class, 'register'])->name('register');
    Route::post('register', [UserController::class, 'customRegistration'])->name('register.post');
    Route::get('verification', [UserController::class, 'verification'])->name('verification');
    Route::post('verification', [UserController::class, 'verify_post'])->name('verify.post');

    // Lupa password
    Route::get('lupa-password', [\App\Http\Controllers\PasswordController::class, 'showRequest'])->name('password.request');
    Route::post('lupa-password', [\App\Http\Controllers\PasswordController::class, 'sendLink'])->name('password.email');
    Route::get('reset-password/{token}', [\App\Http\Controllers\PasswordController::class, 'showReset'])->name('password.reset');
    Route::post('reset-password', [\App\Http\Controllers\PasswordController::class, 'reset'])->name('password.update');
});

Route::middleware('auth')->group(function () {
    Route::post('logout', [UserController::class, 'logout'])->name('logout');

    // Ganti password dari dalam akun
    Route::get('profil/password', [\App\Http\Controllers\PasswordController::class, 'showChange'])->name('password.change');
    Route::put('profil/password', [\App\Http\Controllers\PasswordController::class, 'change'])->name('password.change.update');
});
