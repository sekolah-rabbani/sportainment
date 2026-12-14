<?php

use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

/*
| Login & register publik ditutup sementara karena situs sedang disiapkan.
| Pengunjung diarahkan ke halaman maintenance; admin memakai /admin-login.
| Untuk membuka kembali, pulihkan route aslinya di bawah.
*/
Route::middleware(['guest'])->group(function () {
    Route::any('/login', fn () => redirect()->route('maintenance.index'))->name('login');
    Route::any('login', fn () => redirect()->route('maintenance.index'))->name('login.post');
    Route::any('register', fn () => redirect()->route('maintenance.index'))->name('register');
    Route::any('register', fn () => redirect()->route('maintenance.index'))->name('register.post');
    Route::any('verification', fn () => redirect()->route('maintenance.index'))->name('verification');
    Route::any('verification', fn () => redirect()->route('maintenance.index'))->name('verify.post');
});

Route::middleware('auth')->group(function () {
    Route::post('logout', [UserController::class, 'logout'])->name('logout');
});
