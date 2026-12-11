<?php

namespace App\Models\Aqwa;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Paket membership & per visit AQWA.
 * Tabel: aq_mst_plans
 */
class AqwaPlan extends Model
{
    protected $table = 'aq_mst_plans';

    protected $fillable = [
        'code',
        'type',
        'name',
        'duration_months',
        'price_unit',
        'price',
        'compare_price',
        'promo_ends_at',
        'description',
        'features',
        'is_popular',
        'is_active',
        'is_purchasable',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'features' => 'array',
            'is_popular' => 'boolean',
            'is_active' => 'boolean',
            'is_purchasable' => 'boolean',
            'price' => 'integer',
            'compare_price' => 'integer',
            'promo_ends_at' => 'datetime',
            'duration_months' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }

    public function scopeMembership(Builder $query): Builder
    {
        return $query->where('type', 'membership');
    }

    public function scopeVisit(Builder $query): Builder
    {
        return $query->where('type', 'visit');
    }

    public function orders(): HasMany
    {
        return $this->hasMany(AqwaOrder::class, 'plan_id');
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(AqwaMembership::class, 'plan_id');
    }

    public function getIsVisitAttribute(): bool
    {
        return $this->type === 'visit';
    }

    /**
     * Durasi dalam hari. 1 bulan = 30 hari.
     */
    public function getDurationDaysAttribute(): int
    {
        if ($this->is_visit) {
            return 1;
        }

        return max(1, (int) $this->duration_months) * 30;
    }

    public function getDurationLabelAttribute(): string
    {
        if ($this->is_visit) {
            return '1 kunjungan';
        }

        return $this->duration_months.' bulan ('.$this->duration_days.' hari)';
    }

    public function getIsPromoActiveAttribute(): bool
    {
        if (! $this->compare_price || $this->compare_price <= $this->price) {
            return false;
        }

        return $this->promo_ends_at === null || $this->promo_ends_at->isFuture();
    }

    public function getDiscountPercentAttribute(): int
    {
        if (! $this->is_promo_active) {
            return 0;
        }

        return (int) round((1 - $this->price / $this->compare_price) * 100);
    }
}
