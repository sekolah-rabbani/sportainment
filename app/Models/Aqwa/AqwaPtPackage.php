<?php

namespace App\Models\Aqwa;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Paket Personal Trainer yang dimiliki member.
 * Tabel: aq_pt_packages
 */
class AqwaPtPackage extends Model
{
    protected $table = 'aq_pt_packages';

    public const STATUS_PENDING = 'pending';
    public const STATUS_ACTIVE = 'active';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_EXPIRED = 'expired';
    public const STATUS_CANCELLED = 'cancelled';

    protected $fillable = [
        'user_id',
        'order_id',
        'plan_id',
        'trainer_id',
        'package_name',
        'total_sessions',
        'used_sessions',
        'session_duration_minutes',
        'starts_at',
        'expires_at',
        'status',
        'assigned_at',
        'assigned_by',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'date',
            'expires_at' => 'date',
            'assigned_at' => 'datetime',
            'total_sessions' => 'integer',
            'used_sessions' => 'integer',
            'session_duration_minutes' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(AqwaUser::class, 'user_id');
    }

    public function trainer(): BelongsTo
    {
        return $this->belongsTo(AqwaPtTrainer::class, 'trainer_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(AqwaPlan::class, 'plan_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(AqwaOrder::class, 'order_id');
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(AqwaPtSession::class, 'pt_package_id')->orderBy('session_no');
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', self::STATUS_ACTIVE);
    }

    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where('user_id', $userId);
    }

    public function scopeUsable(Builder $query): Builder
    {
        $today = Carbon::now('Asia/Jakarta')->toDateString();

        return $query->where('status', self::STATUS_ACTIVE)
            ->whereDate('expires_at', '>=', $today);
    }

    public function getRemainingSessionsAttribute(): int
    {
        return max(0, (int) $this->total_sessions - (int) $this->used_sessions);
    }

    public function getIsExpiredAttribute(): bool
    {
        return $this->expires_at && $this->expires_at->lt(Carbon::now('Asia/Jakarta')->startOfDay());
    }

    public function getIsUsableAttribute(): bool
    {
        return $this->status === self::STATUS_ACTIVE && ! $this->is_expired && $this->remaining_sessions > 0;
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_PENDING => 'Menunggu PT',
            self::STATUS_ACTIVE => $this->is_expired ? 'Kadaluwarsa' : 'Aktif',
            self::STATUS_COMPLETED => 'Selesai',
            self::STATUS_EXPIRED => 'Kadaluwarsa',
            self::STATUS_CANCELLED => 'Dibatalkan',
            default => ucfirst((string) $this->status),
        };
    }

    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            self::STATUS_ACTIVE => $this->is_expired ? 'muted' : 'ok',
            self::STATUS_PENDING => 'warn',
            self::STATUS_COMPLETED => 'muted',
            self::STATUS_EXPIRED => 'danger',
            self::STATUS_CANCELLED => 'danger',
            default => 'muted',
        };
    }

    public function getDaysLeftAttribute(): int
    {
        if (! $this->expires_at) {
            return 0;
        }

        $today = Carbon::now('Asia/Jakarta')->startOfDay();

        return $this->expires_at->lt($today) ? 0 : (int) $today->diffInDays($this->expires_at);
    }

    public function nextSession(): ?AqwaPtSession
    {
        return $this->sessions()
            ->whereIn('status', [AqwaPtSession::STATUS_SCHEDULED, AqwaPtSession::STATUS_ONGOING])
            ->orderBy('session_date')
            ->orderBy('start_time')
            ->first();
    }
}
