<?php

namespace App\Services\Aqwa;

use App\Models\Aqwa\AqwaEmployeeLink;
use App\Models\Aqwa\AqwaMembership;
use App\Models\Aqwa\AqwaOrder;
use App\Models\Aqwa\AqwaPlan;
use App\Models\Aqwa\AqwaUser;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Perpanjangan membership oleh admin, termasuk KPK (Kredit Pembelanjaan
 * Karyawan) untuk bulan berikutnya.
 *
 * Alur:
 *  - Admin memilih member + paket 1 Bulan + metode (KPK / tunai / transfer).
 *  - Dibuat pesanan baru berstatus belum dibayar, sehingga MEMBER bisa
 *    melihatnya di akun dan menyelesaikan pembayaran sendiri.
 *  - Membership baru dibuat setelah pembayaran diverifikasi (alur normal),
 *    supaya tidak ada masa aktif yang aktif tanpa pembayaran.
 *
 * Kalau admin ingin langsung mengaktifkan (mis. KPK sudah disetujui HCD),
 * pakai $activateNow = true.
 */
class AqwaRenewalService
{
    /**
     * Buat pesanan perpanjangan untuk seorang member.
     *
     * @return array{ok: bool, message: string, order?: AqwaOrder}
     */
    public function createOrder(
        AqwaUser $user,
        AqwaPlan $plan,
        string $method = 'kpk',
        ?string $note = null,
        ?Carbon $startAt = null,
    ): array {
        if ($plan->is_visit) {
            return ['ok' => false, 'message' => 'Paket visit tidak bisa dipakai untuk perpanjangan membership.'];
        }

        // KPK hanya untuk paket 1 bulan dan member harus terhubung ke NIK.
        if ($method === 'kpk') {
            if ((int) $plan->duration_months !== 1) {
                return ['ok' => false, 'message' => 'KPK hanya berlaku untuk paket 1 Bulan.'];
            }

            $link = AqwaEmployeeLink::where('user_id', $user->id)->first();

            if (! $link) {
                return ['ok' => false, 'message' => 'Akun ini belum terhubung ke NIK karyawan, jadi tidak bisa memakai KPK.'];
            }

            if (! $link->isApproved()) {
                return ['ok' => false, 'message' => 'Relasi NIK akun ini berstatus "'.$link->statusLabel()
                    .'". Setujui dulu di menu Karyawan & KPK sebelum membuat perpanjangan KPK.'];
            }
        }

        // Cegah pesanan perpanjangan ganda yang belum dibayar untuk periode sama.
        $existing = AqwaOrder::where('user_id', $user->id)
            ->where('status', 'unpaid')
            ->where('plan_id', $plan->id)
            ->whereNotNull('employee_nik')
            ->when($method !== 'kpk', fn ($q) => $q->whereNull('employee_nik'))
            ->first();

        if ($existing) {
            return [
                'ok' => false,
                'message' => 'Sudah ada pesanan perpanjangan yang belum dibayar ('.$existing->reference.'). '
                    .'Selesaikan atau batalkan dulu.',
            ];
        }

        $link = $method === 'kpk'
            ? AqwaEmployeeLink::where('user_id', $user->id)->first()
            : null;

        // payment_type HARUS mengikuti metode yang dipilih, bukan selalu 'cash'.
        // Kalau salah, halaman pesanan menampilkan panel "Bayar di Tempat"
        // padahal metodenya transfer manual.
        $paymentType = match ($method) {
            'kpk', 'cash' => 'cash',
            'manual' => 'manual',
            default => 'manual',
        };

        $order = AqwaOrder::create([
            'reference' => $this->reference(),
            'user_id' => $user->id,
            'plan_id' => $plan->id,
            'amount' => $plan->effective_price,
            'base_amount' => $plan->effective_price,
            'discount' => 0,
            'fee' => 0,
            'total' => $plan->effective_price,
            'status' => 'unpaid',
            'payment_type' => $paymentType,
            'payment_method' => $method,
            'employee_nik' => $link?->nik,
            'employee_name' => $link?->employee_name,
            'employee_email' => $link?->employee_email,
            'kpk_period' => $method === 'kpk'
                ? ($startAt ?? Carbon::now('Asia/Jakarta'))->format('Y-m')
                : null,
            'admin_note' => $note,
            'meta' => [
                'created_by_admin' => true,
                'renewal' => true,
            ],
        ]);

        return [
            'ok' => true,
            'message' => 'Pesanan perpanjangan dibuat: '.$order->reference
                .'. Member bisa melihat dan menyelesaikan pembayaran di akunnya.',
            'order' => $order,
        ];
    }

    /**
     * Aktifkan membership dari pesanan perpanjangan (setelah lunas).
     *
     * Nomor member selalu memakai kode permanen user. Periode tidak boleh
     * beririsan: kalau ada membership lain, mulai setelah yang terjauh.
     *
     * @return array{ok: bool, message: string, membership?: AqwaMembership}
     */
    public function activate(AqwaOrder $order, ?Carbon $paidAt = null, ?string $adminName = null): array
    {
        $order->loadMissing('user', 'plan');

        $user = $order->user;
        $plan = $order->plan;

        if (! $user || ! $plan) {
            return ['ok' => false, 'message' => 'Pesanan tidak punya member atau paket yang valid.'];
        }

        if ($plan->is_visit) {
            return ['ok' => false, 'message' => 'Paket visit tidak membuat membership.'];
        }

        // Sudah pernah diaktifkan untuk pesanan ini?
        $sudah = AqwaMembership::where('order_id', $order->id)->first();

        if ($sudah) {
            return ['ok' => true, 'message' => 'Membership untuk pesanan ini sudah ada.', 'membership' => $sudah];
        }

        $days = (int) ($plan->duration_days ?: 30);
        $today = ($paidAt ?? Carbon::now('Asia/Jakarta'))->copy()->startOfDay();

        $lastEnd = AqwaMembership::where('user_id', $user->id)
            ->where('status', '!=', 'cancelled')
            ->max('ends_at');

        $lastEnd = $lastEnd ? Carbon::parse($lastEnd, 'Asia/Jakarta')->startOfDay() : null;

        $start = $lastEnd && $lastEnd->gte($today)
            ? $lastEnd->copy()->addDay()
            : $today->copy();

        $end = $start->copy()->addDays($days - 1);

        $memberCode = $user->permanentMemberCode();

        if (! $memberCode) {
            $memberCode = \App\Support\MemberCode::generate($user->gender, $today);
            $user->update(['member_code' => $memberCode]);
        }

        $membership = DB::transaction(function () use ($order, $user, $plan, $start, $end, $days, $memberCode, $adminName) {
            $membership = AqwaMembership::create([
                'user_id' => $user->id,
                'plan_id' => $plan->id,
                'order_id' => $order->id,
                'member_code' => $memberCode,
                'starts_at' => $start->toDateString(),
                'ends_at' => $end->toDateString(),
                'duration_days' => $days,
                'status' => 'active',
                'source' => 'admin',
                'created_by' => $adminName,
            ]);

            $order->update([
                'status' => 'paid',
                'paid_at' => now(),
                'payment_status' => 'paid',
                'paid_total' => $order->total,
            ]);

            return $membership;
        });

        return [
            'ok' => true,
            'message' => 'Membership aktif: '.$start->format('d M Y').' – '.$end->format('d M Y')
                .'. Nomor member '.$memberCode.'.',
            'membership' => $membership,
        ];
    }

    protected function reference(): string
    {
        do {
            $ref = 'AQW-'.Carbon::now('Asia/Jakarta')->format('ymd').'-'.strtoupper(Str::random(6));
        } while (AqwaOrder::where('reference', $ref)->exists());

        return $ref;
    }
}
