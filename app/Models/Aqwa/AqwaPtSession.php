<?php

namespace App\Models\Aqwa;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Satu sesi Personal Trainer (jadwal + presensi).
 * Tabel: aq_pt_sessions
 */
class AqwaPtSession extends Model
{
    protected $table = 'aq_pt_sessions';

    public const STATUS_SCHEDULED = 'scheduled';
    public const STATUS_ONGOING = 'ongoing';
    public const STATUS_DONE = 'done';
    public const STATUS_MISSED = 'missed';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'pt_package_id',
        'user_id',
        'trainer_id',
        'session_no',
        'session_date',
        'start_time',
        'end_time',
        'duration_minutes',
        'sessions_used',
        'status',
        'checked_in_at',
        'checked_out_at',
        'checked_in_by',
        'checked_out_by',
        'note',
        'trainer_note',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'session_date' => 'date',
            'checked_in_at' => 'datetime',
            'checked_out_at' => 'datetime',
            'session_no' => 'integer',
            'duration_minutes' => 'integer',
            'sessions_used' => 'integer',
        ];
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(AqwaPtPackage::class, 'pt_package_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(AqwaUser::class, 'user_id');
    }

    public function trainer(): BelongsTo
    {
        return $this->belongsTo(AqwaPtTrainer::class, 'trainer_id');
    }

    /**
     * Peserta sesi (termasuk pemilik sesi). Sesi bisa berbarengan / grup.
     */
    public function participants(): HasMany
    {
        return $this->hasMany(AqwaPtSessionParticipant::class, 'pt_session_id');
    }

    public function getIsGroupAttribute(): bool
    {
        return $this->participants->count() > 1;
    }

    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->whereIn('status', [self::STATUS_SCHEDULED, self::STATUS_ONGOING])
            ->orderBy('session_date')
            ->orderBy('start_time');
    }

    public function scopeOnDate(Builder $query, Carbon $date): Builder
    {
        return $query->whereDate('session_date', $date->toDateString());
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_SCHEDULED => 'Terjadwal',
            self::STATUS_ONGOING => 'Berlangsung',
            self::STATUS_DONE => 'Selesai',
            self::STATUS_MISSED => 'Tidak hadir',
            self::STATUS_CANCELLED => 'Dibatalkan',
            default => ucfirst((string) $this->status),
        };
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_SCHEDULED => 'warn',
            self::STATUS_ONGOING => 'ok',
            self::STATUS_DONE => 'muted',
            self::STATUS_MISSED => 'danger',
            self::STATUS_CANCELLED => 'danger',
            default => 'muted',
        };
    }

    public function getTimeRangeLabelAttribute(): string
    {
        $start = self::formatTime($this->start_time);
        $end = self::formatTime($this->end_time);

        if (! $start || ! $end) {
            return '-';
        }

        return $start.' – '.$end;
    }

    public static function formatTime(?string $time): ?string
    {
        $time = trim((string) $time);

        if ($time === '') {
            return null;
        }

        return str_replace(':', '.', substr($time, 0, 5));
    }

    public function getIsTodayAttribute(): bool
    {
        return $this->session_date
            && $this->session_date->isSameDay(Carbon::now('Asia/Jakarta'));
    }

    public function getIsPastAttribute(): bool
    {
        return $this->session_date
            && $this->session_date->lt(Carbon::now('Asia/Jakarta')->startOfDay());
    }
}
