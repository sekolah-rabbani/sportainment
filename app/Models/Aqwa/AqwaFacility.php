<?php

namespace App\Models\Aqwa;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Fasilitas gym yang tampil di halaman publik AQWA.
 * Tabel: aq_mst_facilities
 */
class AqwaFacility extends Model
{
    protected $table = 'aq_mst_facilities';

    protected $fillable = [
        'label',
        'caption',
        'image',
        'image_alt',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }
}
