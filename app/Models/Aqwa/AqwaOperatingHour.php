<?php

namespace App\Models\Aqwa;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Jam operasional AQWA.
 * Tabel: aq_mst_operating_hours
 */
class AqwaOperatingHour extends Model
{
    protected $table = 'aq_mst_operating_hours';

    protected $fillable = [
        'label',
        'open_time',
        'close_time',
        'days',
        'is_active',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'days' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true)->orderBy('sort_order');
    }

    /**
     * Normalisasi jam ke format H:i.
     * Menerima "16", "16:0", "16:00", "7:5" → "16:00", "16:00", "16:00", "07:05".
     */
    public static function normalizeTime(?string $time): ?string
    {
        $time = trim((string) $time);

        if ($time === '') {
            return null;
        }

        if (! preg_match('/^(\d{1,2})(?::(\d{1,2}))?/', $time, $m)) {
            return null;
        }

        $hour = (int) $m[1];
        $minute = isset($m[2]) ? (int) $m[2] : 0;

        if ($hour > 23 || $minute > 59) {
            return null;
        }

        return sprintf('%02d:%02d', $hour, $minute);
    }

    public function getRangeLabelAttribute(): string
    {
        $open = self::normalizeTime($this->open_time) ?? '00:00';
        $close = self::normalizeTime($this->close_time) ?? '00:00';

        return $open.' – '.$close;
    }
}
