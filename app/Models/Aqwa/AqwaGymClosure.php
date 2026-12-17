<?php

namespace App\Models\Aqwa;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Penutupan gym (libur / maintenance / acara internal).
 * Tabel: aq_mst_gym_closures
 */
class AqwaGymClosure extends Model
{
    protected $table = 'aq_mst_gym_closures';

    public const TYPE_HOLIDAY = 'holiday';
    public const TYPE_MAINTENANCE = 'maintenance';
    public const TYPE_EVENT = 'event';
    public const TYPE_OTHER = 'other';

    protected $fillable = [
        'title',
        'description',
        'type',
        'start_date',
        'end_date',
        'start_time',
        'end_time',
        'is_all_day',
        'is_active',
        'created_by',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'is_all_day' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeBetween(Builder $query, Carbon $from, Carbon $to): Builder
    {
        return $query
            ->whereDate('start_date', '<=', $to->toDateString())
            ->whereDate('end_date', '>=', $from->toDateString());
    }

    public function scopeOnDate(Builder $query, Carbon $date): Builder
    {
        return $query
            ->whereDate('start_date', '<=', $date->toDateString())
            ->whereDate('end_date', '>=', $date->toDateString());
    }

    public static function typeOptions(): array
    {
        return [
            self::TYPE_HOLIDAY => 'Libur / Tutup',
            self::TYPE_MAINTENANCE => 'Maintenance / Cleaning',
            self::TYPE_EVENT => 'Acara internal',
            self::TYPE_OTHER => 'Lainnya',
        ];
    }

    public function getTypeLabelAttribute(): string
    {
        return self::typeOptions()[$this->type] ?? ucfirst((string) $this->type);
    }

    public static function formatTime(?string $time): ?string
    {
        $time = trim((string) $time);

        if ($time === '') {
            return null;
        }

        return str_replace(':', '.', substr($time, 0, 5));
    }

    public function getDateRangeLabelAttribute(): string
    {
        $start = $this->start_date?->copy()->locale('id');
        $end = $this->end_date?->copy()->locale('id');

        if (! $start) {
            return '-';
        }

        if (! $end || $start->isSameDay($end)) {
            return $start->translatedFormat('d M Y');
        }

        if ($start->year === $end->year) {
            return $start->translatedFormat('d M').' – '.$end->translatedFormat('d M Y');
        }

        return $start->translatedFormat('d M Y').' – '.$end->translatedFormat('d M Y');
    }

    public function getTimeRangeLabelAttribute(): string
    {
        if ($this->is_all_day) {
            return 'Sepanjang hari';
        }

        $start = self::formatTime($this->start_time);
        $end = self::formatTime($this->end_time);

        if (! $start || ! $end) {
            return 'Sepanjang hari';
        }

        return $start.' – '.$end;
    }

    public function getShortLabelAttribute(): string
    {
        if ($this->is_all_day) {
            return 'Tutup';
        }

        $start = self::formatTime($this->start_time);
        $end = self::formatTime($this->end_time);

        if (! $start || ! $end) {
            return 'Tutup';
        }

        return 'Tutup '.$start.'–'.$end;
    }

    public function coversWholeDay(): bool
    {
        return (bool) $this->is_all_day;
    }

    public function coversTime(Carbon $at): bool
    {
        if ($this->coversWholeDay()) {
            return true;
        }

        $start = self::formatTime($this->start_time);
        $end = self::formatTime($this->end_time);

        if (! $start || ! $end) {
            return true;
        }

        $open = $at->copy()->setTimeFromTimeString(str_replace('.', ':', $start).':00');
        $close = $at->copy()->setTimeFromTimeString(str_replace('.', ':', $end).':00');

        return $at->between($open, $close);
    }
}
