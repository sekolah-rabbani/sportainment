<?php

namespace App\Http\Controllers\Admin\Aqwa;

use App\Http\Controllers\Controller;
use App\Models\Aqwa\AqwaReferral;
use App\Models\Aqwa\AqwaSetting;
use App\Models\Aqwa\AqwaVoucher;
use Illuminate\Http\Request;

/**
 * Pengelolaan referral & voucher personal member.
 */
class ReferralController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status', 'all');

        $query = AqwaReferral::with('referrer', 'referee', 'voucher', 'order');

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($request->filled('q')) {
            $q = trim((string) $request->query('q'));

            $query->where(function ($sub) use ($q) {
                $sub->whereHas('referrer', function ($u) use ($q) {
                    $u->where('name', 'like', "%{$q}%")
                        ->orWhere('member_code', 'like', "%{$q}%")
                        ->orWhere('phone', 'like', "%{$q}%");
                })->orWhereHas('referee', function ($u) use ($q) {
                    $u->where('name', 'like', "%{$q}%")
                        ->orWhere('member_code', 'like', "%{$q}%");
                });
            });
        }

        $referrals = $query->latest('id')->paginate(20)->withQueryString();

        $hitung = [
            'all' => AqwaReferral::count(),
            'pending' => AqwaReferral::where('status', 'pending')->count(),
            'rewarded' => AqwaReferral::where('status', 'rewarded')->count(),
            'skipped' => AqwaReferral::where('status', 'skipped')->count(),
        ];

        $settings = [
            'enabled' => (bool) AqwaSetting::get('referral_enabled', true),
            'percent' => (int) AqwaSetting::get('referral_discount_percent', 15),
            'max_discount' => (int) AqwaSetting::get('referral_max_discount', 50000),
            'valid_days' => (int) AqwaSetting::get('referral_valid_days', 370),
            'max_active' => (int) AqwaSetting::get('referral_max_active_vouchers', 2),
            'first_transaction_only' => (bool) AqwaSetting::get('referral_first_transaction_only', true),
        ];

        $vouchers = AqwaVoucher::with('owner')
            ->where('source', 'referral')
            ->latest('id')
            ->limit(30)
            ->get();

        // Log email terbaru supaya kegagalan pengiriman langsung terlihat.
        $emailLogs = \App\Models\Aqwa\AqwaEmailLog::latest('id')->limit(20)->get();

        $emailStats = [
            'sent' => \App\Models\Aqwa\AqwaEmailLog::where('status', 'sent')->count(),
            'failed' => \App\Models\Aqwa\AqwaEmailLog::where('status', 'failed')->count(),
        ];

        return view('admin.aqwa.referral.index', compact(
            'referrals',
            'hitung',
            'status',
            'settings',
            'vouchers',
            'emailLogs',
            'emailStats'
        ));
    }

    public function updateSettings(Request $request)
    {
        $data = $request->validate([
            'referral_discount_percent' => ['required', 'integer', 'min:1', 'max:100'],
            'referral_max_discount' => ['required', 'integer', 'min:0'],
            'referral_valid_days' => ['required', 'integer', 'min:1', 'max:3650'],
            'referral_max_active_vouchers' => ['required', 'integer', 'min:0', 'max:50'],
        ], [
            'referral_discount_percent.required' => 'Persentase potongan wajib diisi.',
            'referral_discount_percent.max' => 'Persentase maksimal 100.',
            'referral_valid_days.required' => 'Masa berlaku wajib diisi.',
            'referral_max_active_vouchers.required' => 'Batas voucher aktif wajib diisi.',
        ]);

        AqwaSetting::put('referral_enabled', $request->boolean('referral_enabled'), 'boolean');
        AqwaSetting::put('referral_first_transaction_only', $request->boolean('referral_first_transaction_only'), 'boolean');
        AqwaSetting::put('referral_discount_percent', (int) $data['referral_discount_percent'], 'integer');
        AqwaSetting::put('referral_max_discount', (int) $data['referral_max_discount'], 'integer');
        AqwaSetting::put('referral_valid_days', (int) $data['referral_valid_days'], 'integer');
        AqwaSetting::put('referral_max_active_vouchers', (int) $data['referral_max_active_vouchers'], 'integer');

        return back()->with('success', 'Pengaturan referral disimpan.');
    }
}
