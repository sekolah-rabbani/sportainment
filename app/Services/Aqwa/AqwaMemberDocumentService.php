<?php

namespace App\Services\Aqwa;

use App\Models\Aqwa\AqwaMemberDocument;
use App\Models\Aqwa\AqwaMembership;
use App\Models\Aqwa\AqwaOrder;
use Carbon\Carbon;

/**
 * Arsip lampiran dokumen keanggotaan AQWA (sisi admin).
 *
 * Hanya menyimpan data — file PDF digenerate on-the-fly oleh project aqwa
 * saat user mengunduh, jadi tidak memakan storage.
 */
class AqwaMemberDocumentService
{
    public function now(): Carbon
    {
        return Carbon::now('Asia/Jakarta');
    }

    /**
     * Buat arsip lampiran untuk order yang sudah lunas.
     */
    public function recordForOrder(AqwaOrder $order, ?Carbon $issuedDate = null): AqwaMemberDocument
    {
        $user = $order->user;
        $plan = $order->plan;
        $issuedDate = ($issuedDate ?? $this->now())->copy()->startOfDay();

        $membership = AqwaMembership::query()
            ->where('order_id', $order->id)
            ->first();

        $isVisit = (bool) $plan?->is_visit;

        // Nomor member permanen dari user; visit pertama tanpa membership → null.
        $memberCode = $user?->permanentMemberCode();

        if ($isVisit && ! $memberCode) {
            $memberCode = null;
        }

        $sequence = (int) AqwaMemberDocument::query()
            ->where('user_id', $order->user_id)
            ->max('sequence') + 1;

        return AqwaMemberDocument::create([
            'user_id' => $order->user_id,
            'order_id' => $order->id,
            'membership_id' => $membership?->id,
            'type' => $isVisit ? 'visit' : 'membership',
            'member_code_snapshot' => $memberCode,
            'plan_name' => $plan?->name,
            'period_start' => $isVisit ? $order->visit_date : $membership?->starts_at,
            'period_end' => $isVisit ? $order->visit_date : $membership?->ends_at,
            'amount' => (int) ($order->paid_amount ?? $order->total),
            'issued_date' => $issuedDate->toDateString(),
            'sequence' => $sequence,
        ]);
    }
}
