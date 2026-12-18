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
        'session_count',
        'validity_months',
        'session_duration_minutes',
        'price_unit',
        'price',
        'promo_price',
        'promo_starts_at',
        'promo_ends_at',
        'compare_price',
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
            'promo_price' => 'integer',
            'compare_price' => 'integer',
            'promo_starts_at' => 'datetime',
            'promo_ends_at' => 'datetime',
            'duration_months' => 'integer',
            'session_count' => 'integer',
            'validity_months' => 'integer',
            'session_duration_minutes' => 'integer',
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

    public function scopePt(Builder $query): Builder
    {
        return $query->where('type', 'pt');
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

    public function getIsPtAttribute(): bool
    {
        return $this->type === 'pt';
    }

    /**
     * Durasi dalam hari. 1 bulan = 30 hari.
     */
    public function getDurationDaysAttribute(): int
    {
        if ($this->is_visit) {
            return 1;
        }

        if ($this->is_pt) {
            return max(1, (int) $this->validity_months) * 30;
        }

        return max(1, (int) $this->duration_months) * 30;
    }

    public function getDurationLabelAttribute(): string
    {
        if ($this->is_visit) {
            return '1 kunjungan';
        }

        if ($this->is_pt) {
            return $this->session_count.' sesi · maks. '.$this->validity_months.' bulan';
        }

        return $this->duration_months.' bulan ('.$this->duration_days.' hari)';
    }

    /**
     * Harga per sesi untuk paket PT.
     */
    public function getPricePerSessionAttribute(): int
    {
        if (! $this->is_pt || ! $this->session_count) {
            return $this->effective_price;
        }

        return (int) round($this->effective_price / $this->session_count);
    }

    public function getIsPromoActiveAttribute(): bool
    {
        if (! $this->promo_price || $this->promo_price <= 0) {
            return false;
        }

        if ($this->promo_price >= $this->price) {
            return false;
        }

        $now = now('Asia/Jakarta');

        if ($this->promo_starts_at && $now->lt($this->promo_starts_at)) {
            return false;
        }

        if ($this->promo_ends_at && $now->gt($this->promo_ends_at)) {
            return false;
        }

        return true;
    }

    /**
     * Harga yang benar-benar dibayar sekarang (promo kalau sedang berjalan).
     */
    public function getEffectivePriceAttribute(): int
    {
        return $this->is_promo_active ? (int) $this->promo_price : (int) $this->price;
    }

    public function getDiscountPercentAttribute(): int
    {
        if (! $this->is_promo_active || $this->price <= 0) {
            return 0;
        }

        return (int) round((1 - $this->promo_price / $this->price) * 100);
    }
}
