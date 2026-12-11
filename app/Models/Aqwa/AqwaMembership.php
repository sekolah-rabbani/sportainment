<?php

namespace App\Models\Aqwa;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Membership aktif/kadaluwarsa milik member AQWA.
 * Tabel: aq_memberships
 */
class AqwaMembership extends Model
{
    protected $table = 'aq_memberships';

    protected $fillable = [
        'user_id',
        'plan_id',
        'order_id',
        'member_code',
        'starts_at',
        'ends_at',
        'duration_days',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'date',
            'ends_at' => 'date',
            'duration_days' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(AqwaUser::class, 'user_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(AqwaPlan::class, 'plan_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(AqwaOrder::class, 'order_id');
    }

    public function getIsActiveAttribute(): bool
    {
        $today = Carbon::now('Asia/Jakarta')->startOfDay();

        return $this->status === 'active'
            && $this->starts_at->lte($today)
            && $this->ends_at->gte($today);
    }

    public function getDaysLeftAttribute(): int
    {
        return max(0, (int) Carbon::now('Asia/Jakarta')->startOfDay()->diffInDays($this->ends_at->startOfDay(), false));
    }

    public function getTotalDaysAttribute(): int
    {
        return $this->duration_days
            ?? max(1, (int) $this->starts_at->diffInDays($this->ends_at));
    }

    public function getStatusLabelAttribute(): string
    {
        if ($this->is_active) {
            return 'Aktif';
        }

        if ($this->status === 'active' && $this->ends_at->isPast()) {
            return 'Kadaluwarsa';
        }

        return match ($this->status) {
            'pending' => 'Menunggu',
            'cancelled' => 'Dibatalkan',
            default => ucfirst($this->status),
        };
    }
}
