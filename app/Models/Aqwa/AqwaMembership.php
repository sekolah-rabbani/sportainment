<?php

namespace App\Models\Aqwa;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Membership aktif/kadaluwarsa milik member AQWA.
 * Tabel: aq_memberships
 */
class AqwaMembership extends Model
{
    protected $table = 'aq_memberships';

    protected $fillable = [
        'user_id',
        'plan_id',
        'order_id',
        'member_code',
        'starts_at',
        'ends_at',
        'duration_days',
        'status',
        'source',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'date',
            'ends_at' => 'date',
            'duration_days' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(AqwaUser::class, 'user_id');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(AqwaPlan::class, 'plan_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(AqwaOrder::class, 'order_id');
    }

    public function getIsActiveAttribute(): bool
    {
        $today = Carbon::now('Asia/Jakarta')->startOfDay();

        return $this->status === 'active'
            && $this->starts_at->lte($today)
            && $this->ends_at->gte($today);
    }

    public function getDaysLeftAttribute(): int
    {
        return max(0, (int) Carbon::now('Asia/Jakarta')->startOfDay()->diffInDays($this->ends_at->startOfDay(), false));
    }

    public function getTotalDaysAttribute(): int
    {
        return $this->duration_days
            ?? max(1, (int) $this->starts_at->diffInDays($this->ends_at));
    }

    /**
     * Label status untuk tampilan.
     *
     * Semua label memakai Bahasa Indonesia dan menangani setiap kombinasi
     * status + tanggal, supaya tidak pernah muncul "Active" (fallback
     * `ucfirst`) yang berbeda warna badge dari "Aktif".
     */
    public function getStatusLabelAttribute(): string
    {
        $today = Carbon::now('Asia/Jakarta')->startOfDay();

        // Sedang berjalan.
        if ($this->is_active) {
            return 'Aktif';
        }

        // Sudah dibatalkan / belum mulai / sudah lewat.
        if ($this->status === 'cancelled') {
            return 'Dibatalkan';
        }

        if ($this->status === 'pending') {
            return 'Menunggu';
        }

        if ($this->status === 'expired') {
            return 'Kadaluwarsa';
        }

        // status = 'active' tapi tidak sedang berjalan.
        if ($this->status === 'active') {
            if ($this->ends_at->lt($today)) {
                return 'Kadaluwarsa';
            }

            if ($this->starts_at->gt($today)) {
                return 'Akan datang';
            }
        }

        return match ($this->status) {
            'active' => 'Aktif',
            default => ucfirst((string) $this->status),
        };
    }

    /**
     * Varian badge untuk label di atas, supaya warna selalu konsisten
     * dengan teksnya.
     */
    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status_label) {
            'Aktif' => 'aq-badge-ok',
            'Akan datang' => 'aq-badge-warn',
            'Menunggu' => 'aq-badge-warn',
            'Kadaluwarsa' => 'aq-badge-muted',
            'Dibatalkan' => 'aq-badge-danger',
            default => 'aq-badge-muted',
        };
    }
}
