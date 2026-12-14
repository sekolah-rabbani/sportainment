<?php

namespace App\Services\Aqwa;

use App\Models\Aqwa\AqwaOrder;
use App\Models\Aqwa\AqwaReferral;
use App\Models\Aqwa\AqwaSetting;
use App\Models\Aqwa\AqwaUser;
use App\Models\Aqwa\AqwaVoucher;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Pemberian voucher referral dari sisi admin.
 *
 * Dipanggil setelah pembayaran diverifikasi admin. Logika pencarian member
 * dan pencatatan referral ada di project aqwa; di sini hanya bagian
 * pemberian hadiah supaya admin tetap bisa memicu tanpa menunggu aqwa.
 */
class AqwaReferralService
{
    /**
     * Beri voucher ke pengajak kalau order ini berasal dari kode referral.
     */
    public function reward(AqwaOrder $order): ?AqwaVoucher
    {
        $referral = AqwaReferral::where('order_id', $order->id)
            ->where('status', AqwaReferral::STATUS_PENDING)
            ->first();

        if (! $referral) {
            return null;
        }

        $referrer = $referral->referrer;

        if (! $referrer) {
            $referral->update(['status' => AqwaReferral::STATUS_SKIPPED]);

            return null;
        }

        $max = (int) AqwaSetting::get('referral_max_active_vouchers', 2);

        if ($max > 0 && $this->activeVoucherCount($referrer) >= $max) {
            $referral->update(['status' => AqwaReferral::STATUS_SKIPPED]);

            return null;
        }

        $percent = (int) AqwaSetting::get('referral_discount_percent', 15);
        $maxDiscount = (int) AqwaSetting::get('referral_max_discount', 50000);
        $validDays = (int) AqwaSetting::get('referral_valid_days', 370);

        return DB::transaction(function () use ($referral, $referrer, $percent, $maxDiscount, $validDays) {
            $voucher = AqwaVoucher::create([
                'code' => $this->generateCode($referrer),
                'name' => 'Voucher Referral '.$referrer->name,
                'type' => 'percent',
                'value' => $percent,
                'max_discount' => $maxDiscount > 0 ? $maxDiscount : null,
                'min_purchase' => null,
                'quota' => 1,
                'used_count' => 0,
                'per_user_limit' => 1,
                'starts_at' => now('Asia/Jakarta'),
                'ends_at' => now('Asia/Jakarta')->addDays($validDays),
                'is_active' => true,
                'owner_user_id' => $referrer->id,
                'source' => 'referral',
                'note' => 'Dari referral '.$referral->referee?->name,
            ]);

            $referral->update([
                'status' => AqwaReferral::STATUS_REWARDED,
                'voucher_id' => $voucher->id,
                'rewarded_at' => now('Asia/Jakarta'),
            ]);

            // Kirim email ke pengajak lewat AqwaMailService supaya hasilnya
            // tercatat di aq_email_logs (kegagalan jadi terlihat).
            try {
                app(\App\Services\Aqwa\AqwaMailService::class)->send(
                    $referrer,
                    new \App\Mail\AqwaReferralVoucherMail($referrer, $voucher, $referral->referee),
                    'referral-voucher'
                );
            } catch (\Throwable $e) {
                \Log::warning('Email voucher referral gagal', [
                    'user_id' => $referrer->id,
                    'voucher' => $voucher->code,
                    'error' => $e->getMessage(),
                ]);
            }

            return $voucher;
        });
    }

    public function activeVoucherCount(AqwaUser $user): int
    {
        return AqwaVoucher::where('owner_user_id', $user->id)
            ->where('source', 'referral')
            ->where('is_active', true)
            ->where('used_count', 0)
            ->where(function ($q) {
                $q->whereNull('ends_at')->orWhere('ends_at', '>=', now('Asia/Jakarta'));
            })
            ->count();
    }

    protected function generateCode(AqwaUser $user): string
    {
        $base = 'REF-'.($user->member_code ?: 'U'.$user->id);

        for ($i = 0; $i < 20; $i++) {
            $code = $base.'-'.Str::upper(Str::random(2));

            if (! AqwaVoucher::where('code', $code)->exists()) {
                return $code;
            }
        }

        return $base.'-'.Str::upper(Str::random(6));
    }
}
