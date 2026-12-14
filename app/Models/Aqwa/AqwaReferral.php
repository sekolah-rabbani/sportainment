<?php

namespace App\Models\Aqwa;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Catatan referral: member A mengajak member B.
 * Tabel: aq_referrals (dipakai bersama project aqwa)
 */
class AqwaReferral extends Model
{
    protected $table = 'aq_referrals';

    public const STATUS_PENDING = 'pending';

    public const STATUS_REWARDED = 'rewarded';

    public const STATUS_SKIPPED = 'skipped';

    protected $fillable = [
        'referrer_user_id',
        'referee_user_id',
        'order_id',
        'code_used',
        'status',
        'voucher_id',
        'rewarded_at',
    ];

    protected function casts(): array
    {
        return [
            'rewarded_at' => 'datetime',
        ];
    }

    public function referrer(): BelongsTo
    {
        return $this->belongsTo(AqwaUser::class, 'referrer_user_id');
    }

    public function referee(): BelongsTo
    {
        return $this->belongsTo(AqwaUser::class, 'referee_user_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(AqwaOrder::class, 'order_id');
    }

    public function voucher(): BelongsTo
    {
        return $this->belongsTo(AqwaVoucher::class, 'voucher_id');
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_REWARDED => 'Voucher diberikan',
            self::STATUS_SKIPPED => 'Dilewati (slot penuh)',
            default => 'Menunggu lunas',
        };
    }
}
