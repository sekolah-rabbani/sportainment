<?php

namespace App\Models\Aqwa;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Item / gerakan dalam sebuah program latihan.
 * Tabel: aq_mst_program_items
 */
class AqwaProgramItem extends Model
{
    protected $table = 'aq_mst_program_items';

    protected $fillable = [
        'program_id',
        'activity',
        'reps',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'sort_order' => 'integer',
        ];
    }

    public function program(): BelongsTo
    {
        return $this->belongsTo(AqwaProgram::class, 'program_id');
    }
}
