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
| Halaman "under maintenance" untuk login
|--------------------------------------------------------------------------
|
| Situs publik tetap berjalan normal. Yang dibatasi hanya halaman login:
| pengunjung melihat halaman maintenance, sedangkan admin bisa masuk lewat
| tautan kecil di bagian bawah.
|
*/
Route::get('/maintenance', [\App\Http\Controllers\MaintenanceController::class, 'index'])->name('maintenance.index');
Route::get('/admin-login', [\App\Http\Controllers\MaintenanceController::class, 'showLogin'])->name('maintenance.admin.login');
Route::post('/admin-login', [\App\Http\Controllers\MaintenanceController::class, 'login'])->name('maintenance.admin.login.post');

Route::get('/', [HomeController::class, 'index'])->name('home');

Route::get('/jadwal', [ScheduleController::class, 'index'])->name('jadwal');
Route::get('/api/jadwal', [ScheduleController::class, 'data'])->name('jadwal.data');

Route::get('/cart', [HomeController::class, 'cart'])->name('cart');
Route::post('cart', [HomeController::class, 'checkout'])->name('checkout');
Route::post('cart/remove/{id}', [HomeController::class, 'remove_cart'])->name('remove_cart');
Route::get('/sesi', [HomeController::class, 'all_sesi'])->name('sesi');

Route::get('diskon', [DiskonController::class, 'show'])->name('diskon.show');

Route::get('/lapangan/{id}', [LapanganController::class, 'show'])->name('lapangan.detail');

Route::get('/order', [OrderController::class, 'index'])->name('order.index')->middleware('auth');
Route::get('/jadwal-harian/{tgl}', [OrderController::class, 'get_jadwal_per_hari'])->name('jadwal.harian');
Route::get('/order/detail/{id}', [OrderController::class, 'detail'])->name('order.detail');
Route::post('/booking', [OrderController::class, 'store'])->name('booking.store')->middleware('auth');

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
    Route::get('/', [\App\Http\Controllers\Admin\DashboardController::class, 'index'])->middleware('can.aqwa:sportainment.dashboard')->name('dashboard');
    Route::get('dashboard', [\App\Http\Controllers\Admin\DashboardController::class, 'index'])->middleware('can.aqwa:sportainment.dashboard')->name('dashboard.alias');

    /*
    |----------------------------------------------------------------------
    | USER & ROLE
    | Hanya untuk pemegang izin system.users (superadmin).
    |----------------------------------------------------------------------
    */
    Route::middleware('can.aqwa:system.users')->group(function () {
        Route::get('role', [\App\Http\Controllers\Admin\RoleController::class, 'index'])->name('role.index');
        Route::post('role', [\App\Http\Controllers\Admin\RoleController::class, 'store'])->name('role.store');
        Route::put('role/{id}', [\App\Http\Controllers\Admin\RoleController::class, 'update'])->name('role.update');
        Route::delete('role/{id}', [\App\Http\Controllers\Admin\RoleController::class, 'destroy'])->name('role.destroy');
        Route::put('role/{id}/izin', [\App\Http\Controllers\Admin\RoleController::class, 'updatePermissions'])->name('role.permissions');
        Route::put('role/tugaskan', [\App\Http\Controllers\Admin\RoleController::class, 'assign'])->name('role.assign');
    });

    /*
    |----------------------------------------------------------------------
    | AQWA GYM ADMIN
    | Route terpisah (/admin/aqwa) supaya bisa "switch" antara admin
    | Sportainment dan admin AQWA. Kedua project memakai database yang sama,
    | jadi tidak perlu API — langsung query tabel aq_*.
    |----------------------------------------------------------------------
    */
    Route::prefix('aqwa')->name('aqwa.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Admin\Aqwa\DashboardController::class, 'index'])->middleware('can.aqwa:aqwa.dashboard')->name('dashboard');

        // Presensi & resepsionis
        Route::get('presensi', [\App\Http\Controllers\Admin\Aqwa\PresensiController::class, 'index'])->middleware('can.aqwa:aqwa.presensi')->name('presensi.index');
        Route::post('presensi/lookup', [\App\Http\Controllers\Admin\Aqwa\PresensiController::class, 'lookup'])->name('presensi.lookup');

        // Pencarian member untuk form admin (paket PT, perpanjangan, dll).
        Route::get('cari-member', \App\Http\Controllers\Admin\Aqwa\MemberLookupController::class)->name('member.lookup');
        Route::post('presensi/check-in', [\App\Http\Controllers\Admin\Aqwa\PresensiController::class, 'checkIn'])->name('presensi.checkIn');
        Route::post('presensi/check-out', [\App\Http\Controllers\Admin\Aqwa\PresensiController::class, 'checkOut'])->name('presensi.checkOut');
        Route::get('presensi/{userId}/riwayat', [\App\Http\Controllers\Admin\Aqwa\PresensiController::class, 'history'])->name('presensi.history');
        Route::put('presensi/baris/{id}', [\App\Http\Controllers\Admin\Aqwa\PresensiController::class, 'updateAttendance'])->name('presensi.attendance.update');
        Route::delete('presensi/baris/{id}', [\App\Http\Controllers\Admin\Aqwa\PresensiController::class, 'destroyAttendance'])->name('presensi.attendance.destroy');

        // QR lokasi gym (poster statis)
        Route::get('qr-lokasi', [\App\Http\Controllers\Admin\Aqwa\GymQrController::class, 'index'])->middleware('can.aqwa:aqwa.qr')->name('qr.index');
        Route::put('qr-lokasi', [\App\Http\Controllers\Admin\Aqwa\GymQrController::class, 'update'])->name('qr.update');
        Route::post('qr-lokasi/acak', [\App\Http\Controllers\Admin\Aqwa\GymQrController::class, 'regenerate'])->name('qr.regenerate');

        // Membership
        Route::get('membership', [\App\Http\Controllers\Admin\Aqwa\MembershipController::class, 'index'])->middleware('can.aqwa:aqwa.membership')->name('membership.index');
        Route::post('membership', [\App\Http\Controllers\Admin\Aqwa\MembershipController::class, 'store'])->middleware('can.aqwa:aqwa.membership')->name('membership.store');
        Route::get('membership/{id}', [\App\Http\Controllers\Admin\Aqwa\MembershipController::class, 'show'])->name('membership.show');
        Route::post('membership/{id}/perpanjang', [\App\Http\Controllers\Admin\Aqwa\MembershipController::class, 'extend'])->name('membership.extend');
        Route::post('membership/{id}/perpanjang-kpk', [\App\Http\Controllers\Admin\Aqwa\MembershipController::class, 'renew'])->name('membership.renew');
        Route::put('membership/{id}/status', [\App\Http\Controllers\Admin\Aqwa\MembershipController::class, 'updateStatus'])->name('membership.status');

        // Pesanan & pembayaran
        Route::get('pesanan', [\App\Http\Controllers\Admin\Aqwa\OrderController::class, 'index'])->middleware('can.aqwa:aqwa.order')->name('order.index');
        Route::get('pesanan/{id}', [\App\Http\Controllers\Admin\Aqwa\OrderController::class, 'show'])->name('order.show');
        Route::post('pesanan/{id}/verifikasi', [\App\Http\Controllers\Admin\Aqwa\OrderController::class, 'verify'])->name('order.verify');
        Route::delete('pesanan/{id}/pembayaran/{paymentId}', [\App\Http\Controllers\Admin\Aqwa\OrderController::class, 'deletePayment'])->name('order.payment.delete');
        Route::post('pesanan/{id}/tolak', [\App\Http\Controllers\Admin\Aqwa\OrderController::class, 'reject'])->name('order.reject');
        Route::post('pesanan/{id}/batalkan-pembayaran', [\App\Http\Controllers\Admin\Aqwa\OrderController::class, 'cancelPayment'])->name('order.cancelPayment');
        Route::get('pesanan/{id}/bukti', [\App\Http\Controllers\Admin\Aqwa\OrderController::class, 'proof'])->name('order.proof');

        // Pengaturan notifikasi Telegram
        Route::get('telegram', [\App\Http\Controllers\Admin\Aqwa\TelegramController::class, 'index'])->middleware('can.aqwa:aqwa.telegram')->name('telegram.index');
        Route::get('log-email', [\App\Http\Controllers\Admin\Aqwa\EmailLogController::class, 'index'])->middleware('can.aqwa:aqwa.telegram')->name('email.index');
        Route::post('log-email/{id}/kirim-ulang', [\App\Http\Controllers\Admin\Aqwa\EmailLogController::class, 'retry'])->middleware('can.aqwa:aqwa.telegram')->name('email.retry');        Route::put('telegram', [\App\Http\Controllers\Admin\Aqwa\TelegramController::class, 'update'])->name('telegram.update');
        Route::post('telegram/tes', [\App\Http\Controllers\Admin\Aqwa\TelegramController::class, 'test'])->name('telegram.test');
        Route::delete('telegram/log', [\App\Http\Controllers\Admin\Aqwa\TelegramController::class, 'clearLogs'])->name('telegram.clear');

        // Referral & voucher personal
        Route::get('referral', [\App\Http\Controllers\Admin\Aqwa\ReferralController::class, 'index'])->middleware('can.aqwa:aqwa.referral')->name('referral.index');
        Route::put('referral/pengaturan', [\App\Http\Controllers\Admin\Aqwa\ReferralController::class, 'updateSettings'])->name('referral.settings');

        // Member
        Route::get('member', [\App\Http\Controllers\Admin\Aqwa\MemberController::class, 'index'])->middleware('can.aqwa:aqwa.member')->name('member.index');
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
        Route::get('paket', [\App\Http\Controllers\Admin\Aqwa\PlanController::class, 'index'])->middleware('can.aqwa:aqwa.plan')->name('plan.index');
        Route::post('paket', [\App\Http\Controllers\Admin\Aqwa\PlanController::class, 'store'])->name('plan.store');
        Route::put('paket/{id}', [\App\Http\Controllers\Admin\Aqwa\PlanController::class, 'update'])->name('plan.update');
        Route::delete('paket/{id}', [\App\Http\Controllers\Admin\Aqwa\PlanController::class, 'destroy'])->name('plan.destroy');
        Route::put('paket/{id}/toggle', [\App\Http\Controllers\Admin\Aqwa\PlanController::class, 'toggle'])->name('plan.toggle');

        // Voucher
        Route::get('voucher', [\App\Http\Controllers\Admin\Aqwa\VoucherController::class, 'index'])->middleware('can.aqwa:aqwa.voucher')->name('voucher.index');
        Route::post('voucher', [\App\Http\Controllers\Admin\Aqwa\VoucherController::class, 'store'])->name('voucher.store');
        Route::put('voucher/{id}', [\App\Http\Controllers\Admin\Aqwa\VoucherController::class, 'update'])->name('voucher.update');
        Route::delete('voucher/{id}', [\App\Http\Controllers\Admin\Aqwa\VoucherController::class, 'destroy'])->name('voucher.destroy');
        Route::put('voucher/{id}/toggle', [\App\Http\Controllers\Admin\Aqwa\VoucherController::class, 'toggle'])->name('voucher.toggle');

        // Laporan
        Route::get('laporan', [\App\Http\Controllers\Admin\Aqwa\ReportController::class, 'index'])->middleware('can.aqwa:aqwa.report')->name('report.index');

        // Rekap Penerimaan (format HCD)
        Route::get('rekap-penerimaan', [\App\Http\Controllers\Admin\Aqwa\RecapController::class, 'index'])->middleware('can.aqwa:aqwa.report')->name('recap.index');
        Route::get('rekap-penerimaan/unduh', [\App\Http\Controllers\Admin\Aqwa\RecapController::class, 'export'])->middleware('can.aqwa:aqwa.report')->name('recap.export');

        // Rekap Presensi
        Route::get('rekap-presensi', [\App\Http\Controllers\Admin\Aqwa\RecapDataController::class, 'attendance'])->middleware('can.aqwa:aqwa.report')->name('recap.attendance');
        Route::get('rekap-presensi/unduh', [\App\Http\Controllers\Admin\Aqwa\RecapDataController::class, 'attendanceExport'])->middleware('can.aqwa:aqwa.report')->name('recap.attendance.export');

        Route::get('rekap-presensi-pt', [\App\Http\Controllers\Admin\Aqwa\RecapDataController::class, 'ptAttendance'])->middleware('can.aqwa:aqwa.report')->name('recap.ptAttendance');
        Route::get('rekap-presensi-pt/unduh', [\App\Http\Controllers\Admin\Aqwa\RecapDataController::class, 'ptAttendanceExport'])->middleware('can.aqwa:aqwa.report')->name('recap.ptAttendance.export');

        // Rekap Member
        Route::get('rekap-member', [\App\Http\Controllers\Admin\Aqwa\RecapDataController::class, 'members'])->middleware('can.aqwa:aqwa.report')->name('recap.members');
        Route::get('rekap-member/unduh', [\App\Http\Controllers\Admin\Aqwa\RecapDataController::class, 'membersExport'])->middleware('can.aqwa:aqwa.report')->name('recap.members.export');

        // Rekap KPK
        Route::get('rekap-kpk', [\App\Http\Controllers\Admin\Aqwa\RecapDataController::class, 'kpk'])->middleware('can.aqwa:aqwa.report')->name('recap.kpk');
        Route::get('rekap-kpk/unduh', [\App\Http\Controllers\Admin\Aqwa\RecapDataController::class, 'kpkExport'])->middleware('can.aqwa:aqwa.report')->name('recap.kpk.export');

        // Rekap Voucher
        Route::get('rekap-voucher', [\App\Http\Controllers\Admin\Aqwa\RecapDataController::class, 'vouchers'])->middleware('can.aqwa:aqwa.report')->name('recap.vouchers');
        Route::get('rekap-voucher/unduh', [\App\Http\Controllers\Admin\Aqwa\RecapDataController::class, 'vouchersExport'])->middleware('can.aqwa:aqwa.report')->name('recap.vouchers.export');

        // Rekap Referral
        Route::get('rekap-referral', [\App\Http\Controllers\Admin\Aqwa\RecapDataController::class, 'referrals'])->middleware('can.aqwa:aqwa.report')->name('recap.referrals');
        Route::get('rekap-referral/unduh', [\App\Http\Controllers\Admin\Aqwa\RecapDataController::class, 'referralsExport'])->middleware('can.aqwa:aqwa.report')->name('recap.referrals.export');

        // Rekap Pendapatan per metode
        Route::get('rekap-pendapatan', [\App\Http\Controllers\Admin\Aqwa\RecapDataController::class, 'revenue'])->middleware('can.aqwa:aqwa.report')->name('recap.revenue');
        Route::get('rekap-pendapatan/unduh', [\App\Http\Controllers\Admin\Aqwa\RecapDataController::class, 'revenueExport'])->middleware('can.aqwa:aqwa.report')->name('recap.revenue.export');

        // Rekap Member akan kadaluwarsa
        Route::get('rekap-kadaluwarsa', [\App\Http\Controllers\Admin\Aqwa\RecapDataController::class, 'expiring'])->middleware('can.aqwa:aqwa.report')->name('recap.expiring');
        Route::get('rekap-kadaluwarsa/unduh', [\App\Http\Controllers\Admin\Aqwa\RecapDataController::class, 'expiringExport'])->middleware('can.aqwa:aqwa.report')->name('recap.expiring.export');

        // Karyawan & KPK
        Route::get('karyawan', [\App\Http\Controllers\Admin\Aqwa\EmployeeController::class, 'index'])->middleware('can.aqwa:aqwa.employee')->name('employee.index');
        Route::get('karyawan/terikat', [\App\Http\Controllers\Admin\Aqwa\EmployeeController::class, 'linked'])->middleware('can.aqwa:aqwa.employee')->name('employee.linked');
        Route::get('karyawan/rekap', [\App\Http\Controllers\Admin\Aqwa\EmployeeController::class, 'recap'])->middleware('can.aqwa:aqwa.employee')->name('employee.recap');
        Route::get('karyawan/rekap/unduh', [\App\Http\Controllers\Admin\Aqwa\EmployeeController::class, 'export'])->middleware('can.aqwa:aqwa.employee')->name('employee.export');
        Route::post('karyawan/relasi/{id}/setujui', [\App\Http\Controllers\Admin\Aqwa\EmployeeController::class, 'approveLink'])->middleware('can.aqwa:aqwa.employee')->name('employee.link.approve');
        Route::post('karyawan/relasi/{id}/tolak', [\App\Http\Controllers\Admin\Aqwa\EmployeeController::class, 'rejectLink'])->middleware('can.aqwa:aqwa.employee')->name('employee.link.reject');
        Route::put('karyawan/relasi/{id}', [\App\Http\Controllers\Admin\Aqwa\EmployeeController::class, 'updateLink'])->middleware('can.aqwa:aqwa.employee')->name('employee.link.update');

        // Konten
        Route::get('konten/fasilitas', [\App\Http\Controllers\Admin\Aqwa\ContentController::class, 'facility'])->middleware('can.aqwa:aqwa.content')->name('content.facility');
        Route::post('konten/fasilitas', [\App\Http\Controllers\Admin\Aqwa\ContentController::class, 'facilityStore'])->middleware('can.aqwa:aqwa.content')->name('content.facility.store');
        Route::put('konten/fasilitas/{id}', [\App\Http\Controllers\Admin\Aqwa\ContentController::class, 'facilityUpdate'])->middleware('can.aqwa:aqwa.content')->name('content.facility.update');
        Route::delete('konten/fasilitas/{id}', [\App\Http\Controllers\Admin\Aqwa\ContentController::class, 'facilityDestroy'])->middleware('can.aqwa:aqwa.content')->name('content.facility.destroy');

        Route::get('konten/faq', [\App\Http\Controllers\Admin\Aqwa\ContentController::class, 'faq'])->middleware('can.aqwa:aqwa.content')->name('content.faq');
        Route::post('konten/faq', [\App\Http\Controllers\Admin\Aqwa\ContentController::class, 'faqStore'])->middleware('can.aqwa:aqwa.content')->name('content.faq.store');
        Route::put('konten/faq/{id}', [\App\Http\Controllers\Admin\Aqwa\ContentController::class, 'faqUpdate'])->middleware('can.aqwa:aqwa.content')->name('content.faq.update');
        Route::delete('konten/faq/{id}', [\App\Http\Controllers\Admin\Aqwa\ContentController::class, 'faqDestroy'])->middleware('can.aqwa:aqwa.content')->name('content.faq.destroy');

        Route::get('konten/hero', [\App\Http\Controllers\Admin\Aqwa\ContentController::class, 'hero'])->middleware('can.aqwa:aqwa.content')->name('content.hero');
        Route::post('konten/hero', [\App\Http\Controllers\Admin\Aqwa\ContentController::class, 'heroStore'])->middleware('can.aqwa:aqwa.content')->name('content.hero.store');
        Route::put('konten/hero/{id}', [\App\Http\Controllers\Admin\Aqwa\ContentController::class, 'heroUpdate'])->middleware('can.aqwa:aqwa.content')->name('content.hero.update');
        Route::delete('konten/hero/{id}', [\App\Http\Controllers\Admin\Aqwa\ContentController::class, 'heroDestroy'])->middleware('can.aqwa:aqwa.content')->name('content.hero.destroy');

        Route::get('konten/program', [\App\Http\Controllers\Admin\Aqwa\ContentController::class, 'program'])->middleware('can.aqwa:aqwa.content')->name('content.program');
        Route::post('konten/program', [\App\Http\Controllers\Admin\Aqwa\ContentController::class, 'programStore'])->middleware('can.aqwa:aqwa.content')->name('content.program.store');
        Route::put('konten/program/{id}', [\App\Http\Controllers\Admin\Aqwa\ContentController::class, 'programUpdate'])->middleware('can.aqwa:aqwa.content')->name('content.program.update');
        Route::delete('konten/program/{id}', [\App\Http\Controllers\Admin\Aqwa\ContentController::class, 'programDestroy'])->middleware('can.aqwa:aqwa.content')->name('content.program.destroy');

        Route::get('konten/jam', [\App\Http\Controllers\Admin\Aqwa\ContentController::class, 'hours'])->middleware('can.aqwa:aqwa.content')->name('content.hours');
        Route::post('konten/jam', [\App\Http\Controllers\Admin\Aqwa\ContentController::class, 'hoursStore'])->middleware('can.aqwa:aqwa.content')->name('content.hours.store');
        Route::put('konten/jam/{id}', [\App\Http\Controllers\Admin\Aqwa\ContentController::class, 'hoursUpdate'])->middleware('can.aqwa:aqwa.content')->name('content.hours.update');
        Route::delete('konten/jam/{id}', [\App\Http\Controllers\Admin\Aqwa\ContentController::class, 'hoursDestroy'])->middleware('can.aqwa:aqwa.content')->name('content.hours.destroy');

        Route::get('konten/tutup', [\App\Http\Controllers\Admin\Aqwa\ClosureController::class, 'index'])->middleware('can.aqwa:aqwa.content')->name('closure.index');
        Route::post('konten/tutup', [\App\Http\Controllers\Admin\Aqwa\ClosureController::class, 'store'])->middleware('can.aqwa:aqwa.content')->name('closure.store');
        Route::put('konten/tutup/{id}', [\App\Http\Controllers\Admin\Aqwa\ClosureController::class, 'update'])->middleware('can.aqwa:aqwa.content')->name('closure.update');
        Route::delete('konten/tutup/{id}', [\App\Http\Controllers\Admin\Aqwa\ClosureController::class, 'destroy'])->middleware('can.aqwa:aqwa.content')->name('closure.destroy');

        // Personal Trainer
        Route::get('personal-trainer', [\App\Http\Controllers\Admin\Aqwa\TrainerController::class, 'index'])->middleware('can.aqwa:aqwa.pt')->name('trainer.index');
        Route::post('personal-trainer', [\App\Http\Controllers\Admin\Aqwa\TrainerController::class, 'store'])->middleware('can.aqwa:aqwa.pt')->name('trainer.store');
        Route::get('personal-trainer/{id}', [\App\Http\Controllers\Admin\Aqwa\TrainerController::class, 'show'])->middleware('can.aqwa:aqwa.pt')->name('trainer.show');
        Route::put('personal-trainer/{id}', [\App\Http\Controllers\Admin\Aqwa\TrainerController::class, 'update'])->middleware('can.aqwa:aqwa.pt')->name('trainer.update');
        Route::delete('personal-trainer/{id}', [\App\Http\Controllers\Admin\Aqwa\TrainerController::class, 'destroy'])->middleware('can.aqwa:aqwa.pt')->name('trainer.destroy');

        Route::get('paket-pt', [\App\Http\Controllers\Admin\Aqwa\PtPackageController::class, 'index'])->middleware('can.aqwa:aqwa.pt')->name('pt.index');
Route::post('paket-pt', [\App\Http\Controllers\Admin\Aqwa\PtPackageController::class, 'store'])->middleware('can.aqwa:aqwa.pt')->name('pt.store');
        Route::get('paket-pt/{id}', [\App\Http\Controllers\Admin\Aqwa\PtPackageController::class, 'show'])->middleware('can.aqwa:aqwa.pt')->name('pt.show');        Route::post('paket-pt/{id}/assign', [\App\Http\Controllers\Admin\Aqwa\PtPackageController::class, 'assign'])->middleware('can.aqwa:aqwa.pt')->name('pt.assign');
        Route::post('paket-pt/{id}/jadwal', [\App\Http\Controllers\Admin\Aqwa\PtPackageController::class, 'schedule'])->middleware('can.aqwa:aqwa.pt')->name('pt.schedule');
        Route::put('paket-pt/{id}/jadwal/{sessionId}', [\App\Http\Controllers\Admin\Aqwa\PtPackageController::class, 'reschedule'])->middleware('can.aqwa:aqwa.pt')->name('pt.session.reschedule');
        Route::post('paket-pt/{id}/jadwal/{sessionId}/batal', [\App\Http\Controllers\Admin\Aqwa\PtPackageController::class, 'cancelSession'])->middleware('can.aqwa:aqwa.pt')->name('pt.session.cancel');
        Route::post('paket-pt/{id}/jadwal/{sessionId}/tidak-hadir', [\App\Http\Controllers\Admin\Aqwa\PtPackageController::class, 'markMissed'])->middleware('can.aqwa:aqwa.pt')->name('pt.session.missed');
        Route::post('paket-pt/{id}/jadwal/{sessionId}/koreksi', [\App\Http\Controllers\Admin\Aqwa\PtPackageController::class, 'reopenSession'])->middleware('can.aqwa:aqwa.pt')->name('pt.session.reopen');
        Route::post('paket-pt/{id}/jadwal/{sessionId}/peserta', [\App\Http\Controllers\Admin\Aqwa\PtPackageController::class, 'addParticipant'])->middleware('can.aqwa:aqwa.pt')->name('pt.session.participant.add');
        Route::delete('paket-pt/{id}/jadwal/{sessionId}/peserta/{participantId}', [\App\Http\Controllers\Admin\Aqwa\PtPackageController::class, 'removeParticipant'])->middleware('can.aqwa:aqwa.pt')->name('pt.session.participant.remove');
        Route::post('paket-pt/{id}/batal', [\App\Http\Controllers\Admin\Aqwa\PtPackageController::class, 'cancel'])->middleware('can.aqwa:aqwa.pt')->name('pt.cancel');

        // Semua akun AQWA (bukan hanya member)
        Route::get('akun', [\App\Http\Controllers\Admin\Aqwa\UserController::class, 'index'])->middleware('can.aqwa:aqwa.member')->name('user.index');
        Route::post('akun', [\App\Http\Controllers\Admin\Aqwa\UserController::class, 'store'])->middleware('can.aqwa:aqwa.member')->name('user.store');
        Route::get('akun/{id}', [\App\Http\Controllers\Admin\Aqwa\UserController::class, 'show'])->middleware('can.aqwa:aqwa.member')->name('user.show');
        Route::put('akun/{id}', [\App\Http\Controllers\Admin\Aqwa\UserController::class, 'update'])->middleware('can.aqwa:aqwa.member')->name('user.update');
        Route::post('akun/{id}/kirim-ulang-undangan', [\App\Http\Controllers\Admin\Aqwa\UserController::class, 'resendInvite'])->middleware('can.aqwa:aqwa.member')->name('user.resendInvite');
        Route::put('akun/{id}/password', [\App\Http\Controllers\Admin\Aqwa\UserController::class, 'setPassword'])->middleware('can.aqwa:aqwa.member')->name('user.setPassword');
        Route::delete('akun/{id}', [\App\Http\Controllers\Admin\Aqwa\UserController::class, 'destroy'])->middleware('can.aqwa:aqwa.member')->name('user.destroy');

        // Presensi sesi Personal Trainer
        Route::post('presensi/pt/{sessionId}/check-in', [\App\Http\Controllers\Admin\Aqwa\PresensiController::class, 'ptCheckIn'])->middleware('can.aqwa:aqwa.presensi')->name('presensi.pt.checkIn');
        Route::post('presensi/pt/{sessionId}/check-out', [\App\Http\Controllers\Admin\Aqwa\PresensiController::class, 'ptCheckOut'])->middleware('can.aqwa:aqwa.presensi')->name('presensi.pt.checkOut');

        Route::get('konten/metode-bayar', [\App\Http\Controllers\Admin\Aqwa\ContentController::class, 'payment'])->middleware('can.aqwa:aqwa.content')->name('content.payment');
        Route::post('konten/metode-bayar', [\App\Http\Controllers\Admin\Aqwa\ContentController::class, 'paymentStore'])->middleware('can.aqwa:aqwa.content')->name('content.payment.store');
        Route::put('konten/metode-bayar/{id}', [\App\Http\Controllers\Admin\Aqwa\ContentController::class, 'paymentUpdate'])->middleware('can.aqwa:aqwa.content')->name('content.payment.update');
        Route::delete('konten/metode-bayar/{id}', [\App\Http\Controllers\Admin\Aqwa\ContentController::class, 'paymentDestroy'])->middleware('can.aqwa:aqwa.content')->name('content.payment.destroy');
    });

    // Booking & approval
    Route::get('booking', [\App\Http\Controllers\Admin\BookingController::class, 'index'])->middleware('can.aqwa:sportainment.booking')->name('booking.index');
    Route::get('booking/create', [\App\Http\Controllers\Admin\BookingController::class, 'create'])->middleware('can.aqwa:sportainment.booking')->name('booking.create');
    Route::post('booking', [\App\Http\Controllers\Admin\BookingController::class, 'store'])->middleware('can.aqwa:sportainment.booking')->name('booking.store');
    Route::get('booking/{id}', [\App\Http\Controllers\Admin\BookingController::class, 'show'])->middleware('can.aqwa:sportainment.booking')->name('booking.show');
    Route::put('booking/{id}/approve', [\App\Http\Controllers\Admin\BookingController::class, 'approve'])->middleware('can.aqwa:sportainment.booking')->name('booking.approve');
    Route::put('booking/{id}/reject', [\App\Http\Controllers\Admin\BookingController::class, 'reject'])->middleware('can.aqwa:sportainment.booking')->name('booking.reject');
    Route::put('booking/{id}/bayar', [\App\Http\Controllers\Admin\BookingController::class, 'bayar'])->middleware('can.aqwa:sportainment.booking')->name('booking.bayar');
    Route::put('booking/{id}/catatan', [\App\Http\Controllers\Admin\BookingController::class, 'catatan'])->middleware('can.aqwa:sportainment.booking')->name('booking.catatan');
    Route::delete('booking/{id}', [\App\Http\Controllers\Admin\BookingController::class, 'destroy'])->middleware('can.aqwa:sportainment.booking')->name('booking.destroy');

    // Jadwal & blokir
    Route::get('jadwal', [\App\Http\Controllers\Admin\JadwalController::class, 'index'])->middleware('can.aqwa:sportainment.jadwal')->name('jadwal.index');
    Route::post('jadwal/blok', [\App\Http\Controllers\Admin\JadwalController::class, 'storeBlok'])->middleware('can.aqwa:sportainment.jadwal')->name('jadwal.blok.store');
    Route::put('jadwal/blok/{id}', [\App\Http\Controllers\Admin\JadwalController::class, 'updateBlok'])->middleware('can.aqwa:sportainment.jadwal')->name('jadwal.blok.update');
    Route::delete('jadwal/blok/{id}', [\App\Http\Controllers\Admin\JadwalController::class, 'destroyBlok'])->middleware('can.aqwa:sportainment.jadwal')->name('jadwal.blok.destroy');
    Route::put('jadwal/blok/{id}/toggle', [\App\Http\Controllers\Admin\JadwalController::class, 'toggleBlok'])->middleware('can.aqwa:sportainment.jadwal')->name('jadwal.blok.toggle');

    // Lapangan
    Route::get('lapangan', [\App\Http\Controllers\Admin\LapanganController::class, 'index'])->middleware('can.aqwa:sportainment.lapangan')->name('lapangan.index');
    Route::get('lapangan/create', [\App\Http\Controllers\Admin\LapanganController::class, 'create'])->middleware('can.aqwa:sportainment.lapangan')->name('lapangan.create');
    Route::post('lapangan', [\App\Http\Controllers\Admin\LapanganController::class, 'store'])->middleware('can.aqwa:sportainment.lapangan')->name('lapangan.store');
    Route::get('lapangan/{id}/edit', [\App\Http\Controllers\Admin\LapanganController::class, 'edit'])->middleware('can.aqwa:sportainment.lapangan')->name('lapangan.edit');
    Route::put('lapangan/{id}', [\App\Http\Controllers\Admin\LapanganController::class, 'update'])->middleware('can.aqwa:sportainment.lapangan')->name('lapangan.update');
    Route::delete('lapangan/{id}', [\App\Http\Controllers\Admin\LapanganController::class, 'destroy'])->middleware('can.aqwa:sportainment.lapangan')->name('lapangan.destroy');
    Route::put('lapangan/{id}/toggle', [\App\Http\Controllers\Admin\LapanganController::class, 'toggle'])->middleware('can.aqwa:sportainment.lapangan')->name('lapangan.toggle');
    Route::delete('lapangan/{id}/foto/{slot}', [\App\Http\Controllers\Admin\LapanganController::class, 'hapusFoto'])->middleware('can.aqwa:sportainment.lapangan')->name('lapangan.foto.destroy');

    // Sesi
    Route::get('sesi', [\App\Http\Controllers\Admin\SesiController::class, 'index'])->middleware('can.aqwa:sportainment.sesi')->name('sesi.index');
    Route::post('sesi', [\App\Http\Controllers\Admin\SesiController::class, 'store'])->middleware('can.aqwa:sportainment.sesi')->name('sesi.store');
    Route::put('sesi/{id}', [\App\Http\Controllers\Admin\SesiController::class, 'update'])->middleware('can.aqwa:sportainment.sesi')->name('sesi.update');
    Route::delete('sesi/{id}', [\App\Http\Controllers\Admin\SesiController::class, 'destroy'])->middleware('can.aqwa:sportainment.sesi')->name('sesi.destroy');
    Route::put('sesi/{id}/toggle', [\App\Http\Controllers\Admin\SesiController::class, 'toggle'])->middleware('can.aqwa:sportainment.sesi')->name('sesi.toggle');

    // CRM
    Route::get('crm', [\App\Http\Controllers\Admin\CrmController::class, 'index'])->middleware('can.aqwa:sportainment.crm')->name('crm.index');
    Route::post('crm', [\App\Http\Controllers\Admin\CrmController::class, 'store'])->middleware('can.aqwa:sportainment.crm')->name('crm.store');
    Route::get('crm/{id}', [\App\Http\Controllers\Admin\CrmController::class, 'show'])->middleware('can.aqwa:sportainment.crm')->name('crm.show');
    Route::put('crm/{id}', [\App\Http\Controllers\Admin\CrmController::class, 'update'])->middleware('can.aqwa:sportainment.crm')->name('crm.update');
    Route::post('crm/{id}/aktivitas', [\App\Http\Controllers\Admin\CrmController::class, 'aktivitas'])->middleware('can.aqwa:sportainment.crm')->name('crm.aktivitas');
    Route::delete('crm/{id}', [\App\Http\Controllers\Admin\CrmController::class, 'destroy'])->middleware('can.aqwa:sportainment.crm')->name('crm.destroy');
    Route::post('crm/dari-user/{id}', [\App\Http\Controllers\Admin\CrmController::class, 'dariUser'])->middleware('can.aqwa:sportainment.crm')->name('crm.dariUser');

    // Pengguna
    Route::get('user', [\App\Http\Controllers\Admin\UserController::class, 'index'])->middleware('can.aqwa:sportainment.user')->name('user.index');
    Route::get('user/{id}', [\App\Http\Controllers\Admin\UserController::class, 'show'])->middleware('can.aqwa:sportainment.user')->name('user.show');
    Route::put('user/{id}', [\App\Http\Controllers\Admin\UserController::class, 'update'])->middleware('can.aqwa:sportainment.user')->name('user.update');
    Route::put('user/{id}/toggle-admin', [\App\Http\Controllers\Admin\UserController::class, 'toggleAdmin'])->middleware('can.aqwa:sportainment.user')->name('user.toggleAdmin');
    Route::put('user/{id}/verifikasi', [\App\Http\Controllers\Admin\UserController::class, 'verifikasi'])->middleware('can.aqwa:sportainment.user')->name('user.verifikasi');
    Route::put('user/{id}/reset-password', [\App\Http\Controllers\Admin\UserController::class, 'resetPassword'])->middleware('can.aqwa:sportainment.user')->name('user.resetPassword');
    Route::delete('user/{id}', [\App\Http\Controllers\Admin\UserController::class, 'destroy'])->middleware('can.aqwa:sportainment.user')->name('user.destroy');

    // Artikel
    Route::get('artikel', [\App\Http\Controllers\Admin\ArtikelController::class, 'index'])->middleware('can.aqwa:sportainment.artikel')->name('artikel.index');
    Route::get('artikel/create', [\App\Http\Controllers\Admin\ArtikelController::class, 'create'])->middleware('can.aqwa:sportainment.artikel')->name('artikel.create');
    Route::post('artikel', [\App\Http\Controllers\Admin\ArtikelController::class, 'store'])->middleware('can.aqwa:sportainment.artikel')->name('artikel.store');
    Route::get('artikel/{id}/edit', [\App\Http\Controllers\Admin\ArtikelController::class, 'edit'])->middleware('can.aqwa:sportainment.artikel')->name('artikel.edit');
    Route::put('artikel/{id}', [\App\Http\Controllers\Admin\ArtikelController::class, 'update'])->middleware('can.aqwa:sportainment.artikel')->name('artikel.update');
    Route::delete('artikel/{id}', [\App\Http\Controllers\Admin\ArtikelController::class, 'destroy'])->middleware('can.aqwa:sportainment.artikel')->name('artikel.destroy');
    Route::put('artikel/{id}/toggle', [\App\Http\Controllers\Admin\ArtikelController::class, 'toggle'])->middleware('can.aqwa:sportainment.artikel')->name('artikel.toggle');

    // Voucher
    Route::get('diskon', [\App\Http\Controllers\Admin\DiskonController::class, 'index'])->middleware('can.aqwa:sportainment.diskon')->name('diskon.index');
    Route::post('diskon', [\App\Http\Controllers\Admin\DiskonController::class, 'store'])->middleware('can.aqwa:sportainment.diskon')->name('diskon.store');
    Route::put('diskon/{id}', [\App\Http\Controllers\Admin\DiskonController::class, 'update'])->middleware('can.aqwa:sportainment.diskon')->name('diskon.update');
    Route::delete('diskon/{id}', [\App\Http\Controllers\Admin\DiskonController::class, 'destroy'])->middleware('can.aqwa:sportainment.diskon')->name('diskon.destroy');
    Route::put('diskon/{id}/toggle', [\App\Http\Controllers\Admin\DiskonController::class, 'toggle'])->middleware('can.aqwa:sportainment.diskon')->name('diskon.toggle');
});
