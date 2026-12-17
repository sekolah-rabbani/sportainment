<?php

namespace App\Models\Aqwa;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Metode pembayaran AQWA (transfer bank, QRIS, cash, dll).
 * Tabel: aq_mst_payment_methods
 */
class AqwaPaymentMethod extends Model
{
    protected $table = 'aq_mst_payment_methods';

    protected $fillable = [
        'code',
        'type',
        'name',
        'logo',
        'description',
        'group_key',
        'bank_name',
        'account_number',
        'account_holder',
        'image',
        'merchant_name',
        'instructions',
        'is_visible',
        'is_available',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_visible' => 'boolean',
            'is_available' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function scopeVisible(Builder $query): Builder
    {
        return $query->where('is_visible', true)->orderBy('sort_order');
    }

    public function getTypeLabelAttribute(): string
    {
        return match ($this->type) {
            'bank_transfer' => 'Transfer Bank',
            'qris' => 'QRIS',
            'cash' => 'Bayar di Tempat',
            'kpk' => 'KPK',
            'ewallet' => 'E-Wallet',
            default => ucfirst(str_replace('_', ' ', (string) $this->type)),
        };
    }
}
