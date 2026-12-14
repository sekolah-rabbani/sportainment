<?php

use App\Http\Controllers\DiskonController;
use App\Http\Controllers\GoogleController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LapanganController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;
/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the bootstrap/app.php file and all of them will
| be assigned to the "web" middleware group. Now create something great!
|
*/

require __DIR__.'/auth.php';

/*
|--------------------------------------------------------------------------
| Halaman "sedang disiapkan" + pintu masuk admin
|--------------------------------------------------------------------------
|
| Situs publik ditutup sementara. Pengunjung melihat halaman maintenance,
| sedangkan admin bisa masuk lewat tautan kecil di bagian bawah.
|
*/
Route::get('/', [\App\Http\Controllers\MaintenanceController::class, 'index'])->name('maintenance.index');
Route::get('/admin-login', [\App\Http\Controllers\MaintenanceController::class, 'showLogin'])->name('maintenance.admin.login');
Route::post('/admin-login', [\App\Http\Controllers\MaintenanceController::class, 'login'])->name('maintenance.admin.login.post');

Route::get('/home', [HomeController::class, 'index'])->name('home');

/*
| Situs publik ditutup sementara: semua halaman selain halaman maintenance
| dan pintu masuk admin dialihkan ke halaman "sedang disiapkan".
| Untuk membuka kembali, hapus baris redirect di bawah.
*/
Route::any('/jadwal', fn () => redirect()->route('maintenance.index'))->name('jadwal');
Route::any('/api/jadwal', fn () => response()->json(['ok' => false, 'message' => 'Layanan sedang disiapkan.']))->name('jadwal.data');

Route::any('/cart', fn () => redirect()->route('maintenance.index'))->name('cart');
Route::any('cart', fn () => redirect()->route('maintenance.index'))->name('checkout');
Route::any('cart/remove/{id}', fn () => redirect()->route('maintenance.index'))->name('remove_cart');
Route::any('/sesi', fn () => redirect()->route('maintenance.index'))->name('sesi');

Route::any('diskon', fn () => redirect()->route('maintenance.index'))->name('diskon.show');

Route::any('/lapangan/{id}', fn () => redirect()->route('maintenance.index'))->name('lapangan.detail');

Route::any('/order', fn () => redirect()->route('maintenance.index'))->name('order.index');
Route::any('/jadwal-harian/{tgl}', fn () => redirect()->route('maintenance.index'))->name('jadwal.harian');
Route::any('/order/detail/{id}', fn () => redirect()->route('maintenance.index'))->name('order.detail');
Route::any('/booking', fn () => redirect()->route('maintenance.index'))->name('booking.store');

Route::middleware('auth')->group(function () {
    Route::get('profile', [UserController::class, 'profile'])->name('profile');
    Route::get('profile/{id}', [UserController::class, 'profile_by_id'])->name('profile.id');
    Route::put('profile/{id}', [UserController::class, 'profile_update'])->name('profile.update');
});

// login google
Route::controller(GoogleController::class)->group(function () {
    Route::get('/auth/google', 'redirectToGoogle')->name('auth.google');
    Route::get('/auth/google/callback', 'handleGoogleCallback');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/', [\App\Http\Controllers\Admin\DashboardController::class, 'index'])->name('dashboard');
    Route::get('dashboard', [\App\Http\Controllers\Admin\DashboardController::class, 'index'])->name('dashboard.alias');

    /*
    |----------------------------------------------------------------------
    | AQWA GYM ADMIN
    | Route terpisah (/admin/aqwa) supaya bisa "switch" antara admin
    | Sportainment dan admin AQWA. Kedua project memakai database yang sama,
    | jadi tidak perlu API — langsung query tabel aq_*.
    |----------------------------------------------------------------------
    */
    Route::prefix('aqwa')->name('aqwa.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\Aqwa\DashboardController::class, 'index'])->name('dashboard');

        // Presensi & resepsionis
        Route::get('presensi', [\App\Http\Controllers\Admin\Aqwa\PresensiController::class, 'index'])->name('presensi.index');
        Route::post('presensi/lookup', [\App\Http\Controllers\Admin\Aqwa\PresensiController::class, 'lookup'])->name('presensi.lookup');
        Route::post('presensi/check-in', [\App\Http\Controllers\Admin\Aqwa\PresensiController::class, 'checkIn'])->name('presensi.checkIn');
        Route::post('presensi/check-out', [\App\Http\Controllers\Admin\Aqwa\PresensiController::class, 'checkOut'])->name('presensi.checkOut');
        Route::get('presensi/{userId}/riwayat', [\App\Http\Controllers\Admin\Aqwa\PresensiController::class, 'history'])->name('presensi.history');

        // QR lokasi gym (poster statis)
        Route::get('qr-lokasi', [\App\Http\Controllers\Admin\Aqwa\GymQrController::class, 'index'])->name('qr.index');
        Route::put('qr-lokasi', [\App\Http\Controllers\Admin\Aqwa\GymQrController::class, 'update'])->name('qr.update');
        Route::post('qr-lokasi/acak', [\App\Http\Controllers\Admin\Aqwa\GymQrController::class, 'regenerate'])->name('qr.regenerate');

        // Membership
        Route::get('membership', [\App\Http\Controllers\Admin\Aqwa\MembershipController::class, 'index'])->name('membership.index');
        Route::get('membership/{id}', [\App\Http\Controllers\Admin\Aqwa\MembershipController::class, 'show'])->name('membership.show');
        Route::post('membership/{id}/perpanjang', [\App\Http\Controllers\Admin\Aqwa\MembershipController::class, 'extend'])->name('membership.extend');
        Route::put('membership/{id}/status', [\App\Http\Controllers\Admin\Aqwa\MembershipController::class, 'updateStatus'])->name('membership.status');

        // Pesanan & pembayaran
        Route::get('pesanan', [\App\Http\Controllers\Admin\Aqwa\OrderController::class, 'index'])->name('order.index');
        Route::get('pesanan/{id}', [\App\Http\Controllers\Admin\Aqwa\OrderController::class, 'show'])->name('order.show');
        Route::post('pesanan/{id}/verifikasi', [\App\Http\Controllers\Admin\Aqwa\OrderController::class, 'verify'])->name('order.verify');
        Route::delete('pesanan/{id}/pembayaran/{paymentId}', [\App\Http\Controllers\Admin\Aqwa\OrderController::class, 'deletePayment'])->name('order.payment.delete');
        Route::post('pesanan/{id}/tolak', [\App\Http\Controllers\Admin\Aqwa\OrderController::class, 'reject'])->name('order.reject');
        Route::get('pesanan/{id}/bukti', [\App\Http\Controllers\Admin\Aqwa\OrderController::class, 'proof'])->name('order.proof');

        // Pengaturan notifikasi Telegram
        Route::get('telegram', [\App\Http\Controllers\Admin\Aqwa\TelegramController::class, 'index'])->name('telegram.index');
        Route::put('telegram', [\App\Http\Controllers\Admin\Aqwa\TelegramController::class, 'update'])->name('telegram.update');
        Route::post('telegram/tes', [\App\Http\Controllers\Admin\Aqwa\TelegramController::class, 'test'])->name('telegram.test');
        Route::delete('telegram/log', [\App\Http\Controllers\Admin\Aqwa\TelegramController::class, 'clearLogs'])->name('telegram.clear');

        // Referral & voucher personal
        Route::get('referral', [\App\Http\Controllers\Admin\Aqwa\ReferralController::class, 'index'])->name('referral.index');
        Route::put('referral/pengaturan', [\App\Http\Controllers\Admin\Aqwa\ReferralController::class, 'updateSettings'])->name('referral.settings');

        // Member
        Route::get('member', [\App\Http\Controllers\Admin\Aqwa\MemberController::class, 'index'])->name('member.index');
        Route::get('member/{id}', [\App\Http\Controllers\Admin\Aqwa\MemberController::class, 'show'])->name('member.show');
        Route::put('member/{id}', [\App\Http\Controllers\Admin\Aqwa\MemberController::class, 'update'])->name('member.update');
        Route::put('member/{id}/reset-password', [\App\Http\Controllers\Admin\Aqwa\MemberController::class, 'resetPassword'])->name('member.resetPassword');
        Route::post('member/{id}/foto', [\App\Http\Controllers\Admin\Aqwa\MemberController::class, 'uploadPhoto'])->name('member.photo');
        Route::delete('member/{id}/foto', [\App\Http\Controllers\Admin\Aqwa\MemberController::class, 'deletePhoto'])->name('member.photo.delete');
        Route::post('member/{id}/tanda-tangan', [\App\Http\Controllers\Admin\Aqwa\MemberController::class, 'uploadSignature'])->name('member.signature');
        Route::delete('member/{id}/tanda-tangan', [\App\Http\Controllers\Admin\Aqwa\MemberController::class, 'deleteSignature'])->name('member.signature.delete');

        // Gambar member (tanda tangan & foto) — proxy lintas project
        Route::get('member/{id}/gambar/tanda-tangan', [\App\Http\Controllers\Admin\Aqwa\MemberImageController::class, 'signature'])->name('member.image.signature');
        Route::get('member/{id}/gambar/foto', [\App\Http\Controllers\Admin\Aqwa\MemberImageController::class, 'photo'])->name('member.image.photo');
        Route::get('dokumen/{id}/unduh', [\App\Http\Controllers\Admin\Aqwa\MemberController::class, 'downloadDocument'])->name('document.download');
        Route::get('dokumen/{id}/pratinjau', [\App\Http\Controllers\Admin\Aqwa\MemberController::class, 'previewDocument'])->name('document.preview');
        Route::delete('member/{id}', [\App\Http\Controllers\Admin\Aqwa\MemberController::class, 'destroy'])->name('member.destroy');

        // Paket & harga
        Route::get('paket', [\App\Http\Controllers\Admin\Aqwa\PlanController::class, 'index'])->name('plan.index');
        Route::post('paket', [\App\Http\Controllers\Admin\Aqwa\PlanController::class, 'store'])->name('plan.store');
        Route::put('paket/{id}', [\App\Http\Controllers\Admin\Aqwa\PlanController::class, 'update'])->name('plan.update');
        Route::delete('paket/{id}', [\App\Http\Controllers\Admin\Aqwa\PlanController::class, 'destroy'])->name('plan.destroy');
        Route::put('paket/{id}/toggle', [\App\Http\Controllers\Admin\Aqwa\PlanController::class, 'toggle'])->name('plan.toggle');

        // Voucher
        Route::get('voucher', [\App\Http\Controllers\Admin\Aqwa\VoucherController::class, 'index'])->name('voucher.index');
        Route::post('voucher', [\App\Http\Controllers\Admin\Aqwa\VoucherController::class, 'store'])->name('voucher.store');
        Route::put('voucher/{id}', [\App\Http\Controllers\Admin\Aqwa\VoucherController::class, 'update'])->name('voucher.update');
        Route::delete('voucher/{id}', [\App\Http\Controllers\Admin\Aqwa\VoucherController::class, 'destroy'])->name('voucher.destroy');
        Route::put('voucher/{id}/toggle', [\App\Http\Controllers\Admin\Aqwa\VoucherController::class, 'toggle'])->name('voucher.toggle');

        // Laporan
        Route::get('laporan', [\App\Http\Controllers\Admin\Aqwa\ReportController::class, 'index'])->name('report.index');

        // Konten
        Route::get('konten/fasilitas', [\App\Http\Controllers\Admin\Aqwa\ContentController::class, 'facility'])->name('content.facility');
        Route::post('konten/fasilitas', [\App\Http\Controllers\Admin\Aqwa\ContentController::class, 'facilityStore'])->name('content.facility.store');
        Route::put('konten/fasilitas/{id}', [\App\Http\Controllers\Admin\Aqwa\ContentController::class, 'facilityUpdate'])->name('content.facility.update');
        Route::delete('konten/fasilitas/{id}', [\App\Http\Controllers\Admin\Aqwa\ContentController::class, 'facilityDestroy'])->name('content.facility.destroy');

        Route::get('konten/faq', [\App\Http\Controllers\Admin\Aqwa\ContentController::class, 'faq'])->name('content.faq');
        Route::post('konten/faq', [\App\Http\Controllers\Admin\Aqwa\ContentController::class, 'faqStore'])->name('content.faq.store');
        Route::put('konten/faq/{id}', [\App\Http\Controllers\Admin\Aqwa\ContentController::class, 'faqUpdate'])->name('content.faq.update');
        Route::delete('konten/faq/{id}', [\App\Http\Controllers\Admin\Aqwa\ContentController::class, 'faqDestroy'])->name('content.faq.destroy');

        Route::get('konten/hero', [\App\Http\Controllers\Admin\Aqwa\ContentController::class, 'hero'])->name('content.hero');
        Route::post('konten/hero', [\App\Http\Controllers\Admin\Aqwa\ContentController::class, 'heroStore'])->name('content.hero.store');
        Route::put('konten/hero/{id}', [\App\Http\Controllers\Admin\Aqwa\ContentController::class, 'heroUpdate'])->name('content.hero.update');
        Route::delete('konten/hero/{id}', [\App\Http\Controllers\Admin\Aqwa\ContentController::class, 'heroDestroy'])->name('content.hero.destroy');

        Route::get('konten/program', [\App\Http\Controllers\Admin\Aqwa\ContentController::class, 'program'])->name('content.program');
        Route::post('konten/program', [\App\Http\Controllers\Admin\Aqwa\ContentController::class, 'programStore'])->name('content.program.store');
        Route::put('konten/program/{id}', [\App\Http\Controllers\Admin\Aqwa\ContentController::class, 'programUpdate'])->name('content.program.update');
        Route::delete('konten/program/{id}', [\App\Http\Controllers\Admin\Aqwa\ContentController::class, 'programDestroy'])->name('content.program.destroy');

        Route::get('konten/jam', [\App\Http\Controllers\Admin\Aqwa\ContentController::class, 'hours'])->name('content.hours');
        Route::post('konten/jam', [\App\Http\Controllers\Admin\Aqwa\ContentController::class, 'hoursStore'])->name('content.hours.store');
        Route::put('konten/jam/{id}', [\App\Http\Controllers\Admin\Aqwa\ContentController::class, 'hoursUpdate'])->name('content.hours.update');
        Route::delete('konten/jam/{id}', [\App\Http\Controllers\Admin\Aqwa\ContentController::class, 'hoursDestroy'])->name('content.hours.destroy');

        Route::get('konten/metode-bayar', [\App\Http\Controllers\Admin\Aqwa\ContentController::class, 'payment'])->name('content.payment');
        Route::post('konten/metode-bayar', [\App\Http\Controllers\Admin\Aqwa\ContentController::class, 'paymentStore'])->name('content.payment.store');
        Route::put('konten/metode-bayar/{id}', [\App\Http\Controllers\Admin\Aqwa\ContentController::class, 'paymentUpdate'])->name('content.payment.update');
        Route::delete('konten/metode-bayar/{id}', [\App\Http\Controllers\Admin\Aqwa\ContentController::class, 'paymentDestroy'])->name('content.payment.destroy');
    });

    // Booking & approval
    Route::get('booking', [\App\Http\Controllers\Admin\BookingController::class, 'index'])->name('booking.index');
    Route::get('booking/create', [\App\Http\Controllers\Admin\BookingController::class, 'create'])->name('booking.create');
    Route::post('booking', [\App\Http\Controllers\Admin\BookingController::class, 'store'])->name('booking.store');
    Route::get('booking/{id}', [\App\Http\Controllers\Admin\BookingController::class, 'show'])->name('booking.show');
    Route::put('booking/{id}/approve', [\App\Http\Controllers\Admin\BookingController::class, 'approve'])->name('booking.approve');
    Route::put('booking/{id}/reject', [\App\Http\Controllers\Admin\BookingController::class, 'reject'])->name('booking.reject');
    Route::put('booking/{id}/bayar', [\App\Http\Controllers\Admin\BookingController::class, 'bayar'])->name('booking.bayar');
    Route::put('booking/{id}/catatan', [\App\Http\Controllers\Admin\BookingController::class, 'catatan'])->name('booking.catatan');
    Route::delete('booking/{id}', [\App\Http\Controllers\Admin\BookingController::class, 'destroy'])->name('booking.destroy');

    // Jadwal & blokir
    Route::get('jadwal', [\App\Http\Controllers\Admin\JadwalController::class, 'index'])->name('jadwal.index');
    Route::post('jadwal/blok', [\App\Http\Controllers\Admin\JadwalController::class, 'storeBlok'])->name('jadwal.blok.store');
    Route::put('jadwal/blok/{id}', [\App\Http\Controllers\Admin\JadwalController::class, 'updateBlok'])->name('jadwal.blok.update');
    Route::delete('jadwal/blok/{id}', [\App\Http\Controllers\Admin\JadwalController::class, 'destroyBlok'])->name('jadwal.blok.destroy');
    Route::put('jadwal/blok/{id}/toggle', [\App\Http\Controllers\Admin\JadwalController::class, 'toggleBlok'])->name('jadwal.blok.toggle');

    // Lapangan
    Route::get('lapangan', [\App\Http\Controllers\Admin\LapanganController::class, 'index'])->name('lapangan.index');
    Route::get('lapangan/create', [\App\Http\Controllers\Admin\LapanganController::class, 'create'])->name('lapangan.create');
    Route::post('lapangan', [\App\Http\Controllers\Admin\LapanganController::class, 'store'])->name('lapangan.store');
    Route::get('lapangan/{id}/edit', [\App\Http\Controllers\Admin\LapanganController::class, 'edit'])->name('lapangan.edit');
    Route::put('lapangan/{id}', [\App\Http\Controllers\Admin\LapanganController::class, 'update'])->name('lapangan.update');
    Route::delete('lapangan/{id}', [\App\Http\Controllers\Admin\LapanganController::class, 'destroy'])->name('lapangan.destroy');
    Route::put('lapangan/{id}/toggle', [\App\Http\Controllers\Admin\LapanganController::class, 'toggle'])->name('lapangan.toggle');
    Route::delete('lapangan/{id}/foto/{slot}', [\App\Http\Controllers\Admin\LapanganController::class, 'hapusFoto'])->name('lapangan.foto.destroy');

    // Sesi
    Route::get('sesi', [\App\Http\Controllers\Admin\SesiController::class, 'index'])->name('sesi.index');
    Route::post('sesi', [\App\Http\Controllers\Admin\SesiController::class, 'store'])->name('sesi.store');
    Route::put('sesi/{id}', [\App\Http\Controllers\Admin\SesiController::class, 'update'])->name('sesi.update');
    Route::delete('sesi/{id}', [\App\Http\Controllers\Admin\SesiController::class, 'destroy'])->name('sesi.destroy');
    Route::put('sesi/{id}/toggle', [\App\Http\Controllers\Admin\SesiController::class, 'toggle'])->name('sesi.toggle');

    // CRM
    Route::get('crm', [\App\Http\Controllers\Admin\CrmController::class, 'index'])->name('crm.index');
    Route::post('crm', [\App\Http\Controllers\Admin\CrmController::class, 'store'])->name('crm.store');
    Route::get('crm/{id}', [\App\Http\Controllers\Admin\CrmController::class, 'show'])->name('crm.show');
    Route::put('crm/{id}', [\App\Http\Controllers\Admin\CrmController::class, 'update'])->name('crm.update');
    Route::post('crm/{id}/aktivitas', [\App\Http\Controllers\Admin\CrmController::class, 'aktivitas'])->name('crm.aktivitas');
    Route::delete('crm/{id}', [\App\Http\Controllers\Admin\CrmController::class, 'destroy'])->name('crm.destroy');
    Route::post('crm/dari-user/{id}', [\App\Http\Controllers\Admin\CrmController::class, 'dariUser'])->name('crm.dariUser');

    // Pengguna
    Route::get('user', [\App\Http\Controllers\Admin\UserController::class, 'index'])->name('user.index');
    Route::get('user/{id}', [\App\Http\Controllers\Admin\UserController::class, 'show'])->name('user.show');
    Route::put('user/{id}', [\App\Http\Controllers\Admin\UserController::class, 'update'])->name('user.update');
    Route::put('user/{id}/toggle-admin', [\App\Http\Controllers\Admin\UserController::class, 'toggleAdmin'])->name('user.toggleAdmin');
    Route::put('user/{id}/verifikasi', [\App\Http\Controllers\Admin\UserController::class, 'verifikasi'])->name('user.verifikasi');
    Route::put('user/{id}/reset-password', [\App\Http\Controllers\Admin\UserController::class, 'resetPassword'])->name('user.resetPassword');
    Route::delete('user/{id}', [\App\Http\Controllers\Admin\UserController::class, 'destroy'])->name('user.destroy');

    // Artikel
    Route::get('artikel', [\App\Http\Controllers\Admin\ArtikelController::class, 'index'])->name('artikel.index');
    Route::get('artikel/create', [\App\Http\Controllers\Admin\ArtikelController::class, 'create'])->name('artikel.create');
    Route::post('artikel', [\App\Http\Controllers\Admin\ArtikelController::class, 'store'])->name('artikel.store');
    Route::get('artikel/{id}/edit', [\App\Http\Controllers\Admin\ArtikelController::class, 'edit'])->name('artikel.edit');
    Route::put('artikel/{id}', [\App\Http\Controllers\Admin\ArtikelController::class, 'update'])->name('artikel.update');
    Route::delete('artikel/{id}', [\App\Http\Controllers\Admin\ArtikelController::class, 'destroy'])->name('artikel.destroy');
    Route::put('artikel/{id}/toggle', [\App\Http\Controllers\Admin\ArtikelController::class, 'toggle'])->name('artikel.toggle');

    // Voucher
    Route::get('diskon', [\App\Http\Controllers\Admin\DiskonController::class, 'index'])->name('diskon.index');
    Route::post('diskon', [\App\Http\Controllers\Admin\DiskonController::class, 'store'])->name('diskon.store');
    Route::put('diskon/{id}', [\App\Http\Controllers\Admin\DiskonController::class, 'update'])->name('diskon.update');
    Route::delete('diskon/{id}', [\App\Http\Controllers\Admin\DiskonController::class, 'destroy'])->name('diskon.destroy');
    Route::put('diskon/{id}/toggle', [\App\Http\Controllers\Admin\DiskonController::class, 'toggle'])->name('diskon.toggle');
});
