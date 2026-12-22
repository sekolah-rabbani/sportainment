<?php

namespace App\Models\Aqwa;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Peserta satu sesi PT (sesi berbarengan / grup).
 * Tabel: aq_pt_session_participants
 */
class AqwaPtSessionParticipant extends Model
{
    protected $table = 'aq_pt_session_participants';

    public const STATUS_SCHEDULED = 'scheduled';
    public const STATUS_ONGOING = 'ongoing';
    public const STATUS_DONE = 'done';
    public const STATUS_MISSED = 'missed';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'pt_session_id',
        'user_id',
        'pt_package_id',
        'status',
        'sessions_used',
        'checked_in_at',
        'checked_out_at',
        'checked_in_by',
        'checked_out_by',
        'note',
        'added_by',
    ];

    protected function casts(): array
    {
        return [
            'checked_in_at' => 'datetime',
            'checked_out_at' => 'datetime',
            'sessions_used' => 'integer',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(AqwaPtSession::class, 'pt_session_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(AqwaUser::class, 'user_id');
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(AqwaPtPackage::class, 'pt_package_id');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', [self::STATUS_SCHEDULED, self::STATUS_ONGOING]);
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

    public function getIsTodayAttribute(): bool
    {
        return $this->session?->session_date?->isSameDay(Carbon::now('Asia/Jakarta')) ?? false;
    }
}
