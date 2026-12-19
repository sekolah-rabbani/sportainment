<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Batasi panjang string index agar kompatibel dengan MySQL lama (utf8mb4).
        Schema::defaultStringLength(191);

        // Admin tidak memakai Tailwind, jadi view pagination bawaan Laravel
        // (class Tailwind) tampil rusak: SVG panah raksasa tanpa style.
        // Semua ->links() memakai view bertema admin ini.
        \Illuminate\Pagination\Paginator::defaultView('pagination.admin');
        \Illuminate\Pagination\Paginator::defaultSimpleView('pagination.admin');

        $this->configureRateLimiting();

        // Badge jumlah pada sidebar admin.
        \Illuminate\Support\Facades\View::composer('admin.layouts.app', function ($view) {
            $view->with('navPending', \App\Models\Order::where('status_approval', 1)->count());
            $view->with('navFollowUp', \App\Models\CrmLead::whereNotNull('next_follow_up')
                ->whereDate('next_follow_up', '<=', now('Asia/Jakarta')->toDateString())
                ->whereNotIn('status', ['deal', 'batal'])
                ->count());
        });

        // Badge jumlah pada sidebar admin AQWA.
        \Illuminate\Support\Facades\View::composer('admin.aqwa.layouts.app', function ($view) {
            $today = now('Asia/Jakarta')->toDateString();

            $view->with('navInside', \App\Models\Aqwa\AqwaAttendance::whereDate('date', $today)
                ->whereNull('checked_out_at')
                ->count());

            // Pesanan yang perlu tindakan admin: belum lunas dan sudah
            // dikonfirmasi user (atau tunai yang menunggu verifikasi).
            // Memakai scope yang sama dengan halaman daftar pesanan supaya
            // angkanya selalu konsisten.
            $view->with('navPendingOrder', \App\Models\Aqwa\AqwaOrder::needsAdminAction()->count());

            // Total pesanan belum bayar (termasuk yang member belum konfirmasi).
            $view->with('navUnpaidOrder', \App\Models\Aqwa\AqwaOrder::where('status', 'unpaid')->count());

            // Relasi NIK karyawan yang menunggu persetujuan admin.
            $view->with('navPendingEmployee', \App\Models\Aqwa\AqwaEmployeeLink::where('status', 'pending')->count());

            // Email notifikasi yang gagal terkirim (perlu perhatian admin).
            $view->with('navFailedEmail', \App\Models\Aqwa\AqwaEmailLog::where('status', 'failed')->count());

            // Paket PT yang belum di-assign ke Personal Trainer.
            $view->with('navPendingPt', \App\Models\Aqwa\AqwaPtPackage::where('status', 'pending')->count());

            // Akun yang dibuatkan admin tapi password-nya belum di-set user.
            $view->with('navPendingPassword', \App\Models\Aqwa\AqwaUser::whereNull('password_set_at')->count());
        });
    }

    /**
     * Configure the rate limiters for the application.
     */
    protected function configureRateLimiting(): void
    {
        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });
    }
}
