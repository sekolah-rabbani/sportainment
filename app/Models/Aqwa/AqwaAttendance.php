<?php

namespace App\Models\Aqwa;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Presensi gym (check-in / check-out).
 * Tabel: aq_attendances
 *
 * Member boleh punya banyak baris per hari (pagi & malam).
 * Tiket visit hanya sekali pakai.
 */
class AqwaAttendance extends Model
{
    protected $table = 'aq_attendances';

    protected $fillable = [
        'user_id',
        'membership_id',
        'order_id',
        'date',
        'checked_in_at',
        'checked_out_at',
        'note',
        'source',
        'checked_in_by',
        'checked_out_by',
    ];

    protected function casts(): array
    {
        return [
            'date' => 'date',
            'checked_in_at' => 'datetime',
            'checked_out_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(AqwaUser::class, 'user_id');
    }

    public function membership(): BelongsTo
    {
        return $this->belongsTo(AqwaMembership::class, 'membership_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(AqwaOrder::class, 'order_id');
    }

    public function getDurationAttribute(): ?string
    {
        if (! $this->checked_in_at || ! $this->checked_out_at) {
            return null;
        }

        $minutes = (int) $this->checked_in_at->diffInMinutes($this->checked_out_at);

        return intdiv($minutes, 60).'j '.($minutes % 60).'m';
    }

    public function getDurationMinutesAttribute(): int
    {
        if (! $this->checked_in_at || ! $this->checked_out_at) {
            return 0;
        }

        return (int) $this->checked_in_at->diffInMinutes($this->checked_out_at);
    }

    public function getIsOpenAttribute(): bool
    {
        return $this->checked_in_at !== null && $this->checked_out_at === null;
    }

    public function getSourceLabelAttribute(): string
    {
        return match ($this->source) {
            'member' => 'Mandiri',
            'visit' => 'Tiket visit',
            'admin' => 'Resepsionis',
            'qr' => 'Scan QR',
            default => ucfirst((string) $this->source),
        };
    }
}
