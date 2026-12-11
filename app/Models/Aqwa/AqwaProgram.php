<?php

namespace App\Models\Aqwa;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Program latihan AQWA.
 * Tabel: aq_mst_programs
 */
class AqwaProgram extends Model
{
    protected $table = 'aq_mst_programs';

    protected $fillable = [
        'name',
        'description',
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

    public function items(): HasMany
    {
        return $this->hasMany(AqwaProgramItem::class, 'program_id')->orderBy('sort_order');
    }
}
