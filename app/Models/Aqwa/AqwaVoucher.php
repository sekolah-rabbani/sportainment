<?php

namespace App\Models\Aqwa;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Voucher / diskon AQWA.
 * Tabel: aq_mst_vouchers
 */
class AqwaVoucher extends Model
{
    protected $table = 'aq_mst_vouchers';

    protected $fillable = [
        'code',
        'owner_user_id',
        'source',
        'note',
        'name',
        'type',
        'value',
        'max_discount',
        'min_purchase',
        'quota',
        'used_count',
        'per_user_limit',
        'starts_at',
        'ends_at',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'integer',
            'max_discount' => 'integer',
            'min_purchase' => 'integer',
            'quota' => 'integer',
            'used_count' => 'integer',
            'per_user_limit' => 'integer',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(AqwaOrder::class, 'voucher_id');
    }

    public function getIsRunningAttribute(): bool
    {
        $now = now('Asia/Jakarta');

        if (! $this->is_active) {
            return false;
        }

        if ($this->starts_at && $this->starts_at->isFuture()) {
            return false;
        }

        if ($this->ends_at && $this->ends_at->isPast()) {
            return false;
        }

        if ($this->quota !== null && $this->used_count >= $this->quota) {
            return false;
        }

        return true;
    }

    public function getTypeLabelAttribute(): string
    {
        return match ($this->type) {
            'percent' => 'Persen',
            'fixed' => 'Nominal',
            default => ucfirst((string) $this->type),
        };
    }

    public function getValueLabelAttribute(): string
    {
        if ($this->type === 'percent') {
            return $this->value.'%';
        }

        return 'Rp '.number_format((int) $this->value, 0, ',', '.');
    }
}
