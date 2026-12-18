<?php

namespace App\Models\Aqwa;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Pesanan paket AQWA (membership maupun per visit).
 * Tabel: aq_orders
 */
class AqwaOrder extends Model
{
    protected $table = 'aq_orders';

    protected $fillable = [
        'reference',
        'user_id',
        'plan_id',
        'pt_plan_id',
        'pt_amount',
        'visit_date',
        'checkin_code',
        'voucher_id',
        'voucher_code',
        'amount',
        'base_amount',
        'discount',
        'unique_code',
        'fee',
        'total',
        'paid_amount',
        'paid_total',
        'payment_status',
        'payment_date',
        'amount_note',
        'status',
        'payment_type',
        'payment_method',
        'employee_nik',
        'employee_name',
        'employee_email',
        'kpk_period',
        'payment_channel',
        'tripay_reference',
        'checkout_url',
        'proof_path',
        'paid_at',
        'claimed_paid_at',
        'verified_at',
        'verified_by',
        'verified_by_name',
        'cancelled_at',
        'cancelled_by_name',
        'cancel_reason',
        'admin_note',
        'expires_at',
        'meta',
    ];

    protected function casts(): array
    {
        return [
            'visit_date' => 'date',
            'paid_at' => 'datetime',
            'claimed_paid_at' => 'datetime',
            'verified_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'expires_at' => 'datetime',
            'meta' => 'array',
            'amount' => 'integer',
            'base_amount' => 'integer',
            'discount' => 'integer',
            'unique_code' => 'integer',
            'fee' => 'integer',
            'total' => 'integer',
            'paid_amount' => 'integer',
            'paid_total' => 'integer',
            'payment_date' => 'date',
            'pt_amount' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $order) {
            if (empty($order->reference)) {
                $order->reference = 'AQW-'.now('Asia/Jakarta')->format('ymd').'-'.\Illuminate\Support\Str::upper(\Illuminate\Support\Str::random(6));
            }

            if (empty($order->checkin_code)) {
                $order->checkin_code = 'AQW-'.\Illuminate\Support\Str::upper(\Illuminate\Support\Str::random(10));
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(AqwaUser::class, 'user_id');
    }

    /**
     * Admin (dari tabel users) yang memverifikasi pembayaran.
     */
    public function verifiedBy(): BelongsTo
    {
        return $this->belongsTo(\App\Models\User::class, 'verified_by');
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(AqwaPlan::class, 'plan_id');
    }

    /**
     * Paket Personal Trainer yang ikut dibeli di order ini (opsional).
     */
    public function ptPlan(): BelongsTo
    {
        return $this->belongsTo(AqwaPlan::class, 'pt_plan_id');
    }

    /**
     * Paket PT yang dihasilkan dari order ini.
     */
    public function ptPackages(): HasMany
    {
        return $this->hasMany(AqwaPtPackage::class, 'order_id');
    }

    public function getHasPtAttribute(): bool
    {
        return (int) ($this->pt_plan_id ?? 0) > 0;
    }

    /**
     * Order ini hanya berisi paket PT (tanpa membership).
     */
    public function getIsPtOnlyAttribute(): bool
    {
        return $this->has_pt && (bool) $this->plan?->is_pt;
    }

    public function memberships(): HasMany
    {
        return $this->hasMany(AqwaMembership::class, 'order_id');
    }

    public function attendances(): HasMany
    {
        return $this->hasMany(AqwaAttendance::class, 'order_id');
    }

    /**
     * Rincian pembayaran bertahap (split payment).
     */
    public function orderPayments(): HasMany
    {
        return $this->hasMany(AqwaOrderPayment::class, 'order_id')->orderBy('paid_at')->orderBy('id');
    }

    /**
     * Total yang sudah dibayar (hanya baris berstatus paid).
     */
    public function getPaidTotalAttribute(): int
    {
        $stored = (int) ($this->attributes['paid_total'] ?? 0);

        if ($stored > 0) {
            return $stored;
        }

        return (int) $this->orderPayments()->where('status', 'paid')->sum('amount');
    }

    /**
     * Sisa tagihan yang belum dibayar.
     */
    public function getOutstandingAttribute(): int
    {
        return max(0, (int) $this->total - $this->paid_total);
    }

    /**
     * Kelebihan bayar (kalau ada).
     */
    public function getOverpaidAttribute(): int
    {
        return max(0, $this->paid_total - (int) $this->total);
    }

    /**
     * Status pembayaran: unpaid | partial | paid | overpaid.
     */
    public function getPaymentStatusLabelAttribute(): string
    {
        return match ($this->payment_status) {
            'paid' => 'Lunas',
            'overpaid' => 'Lunas (lebih bayar)',
            'partial' => 'Sebagian',
            default => 'Belum dibayar',
        };
    }

    /**
     * Metode pembayaran yang dipilih (bank transfer / QRIS / cash).
     *
     * Kode disimpan di kolom payment_method; sebagian order lama hanya
     * menyimpannya di dalam meta.payment_method_code.
     */
    public function paymentMethod(): BelongsTo
    {
        return $this->belongsTo(AqwaPaymentMethod::class, 'payment_method', 'code');
    }

    /**
     * Pesanan yang PERLU TINDAKAN admin sekarang:
     * belum lunas DAN (sudah dikonfirmasi member ATAU tunai/KPK yang
     * menunggu verifikasi di tempat).
     *
     * Dipakai bersama oleh badge sidebar dan halaman daftar pesanan supaya
     * angkanya selalu sama.
     */
    public function scopeNeedsAdminAction(Builder $query): Builder
    {
        return $query->where('status', 'unpaid')
            ->where(function ($q) {
                $q->whereNotNull('claimed_paid_at')
                    ->orWhereIn('payment_type', ['cash']);
            });
    }

    /**
     * Pesanan belum bayar yang member belum konfirmasi — admin belum bisa
     * berbuat apa-apa selain menunggu.
     */
    public function scopeAwaitingMember(Builder $query): Builder
    {
        return $query->where('status', 'unpaid')
            ->whereNull('claimed_paid_at')
            ->where('payment_type', '!=', 'cash');
    }

    /**
     * Kode metode pembayaran, termasuk fallback ke meta untuk order lama.
     */
    public function getPaymentMethodCodeAttribute(): ?string
    {
        $code = $this->payment_method ?: ($this->meta['payment_method_code'] ?? null);

        return $code !== null && $code !== '' ? (string) $code : null;
    }

    /**
     * Detail metode pembayaran untuk ditampilkan ke admin.
     */
    public function getPaymentMethodDetailAttribute(): ?AqwaPaymentMethod
    {
        $code = $this->payment_method_code;

        if (! $code) {
            return null;
        }

        return AqwaPaymentMethod::where('code', $code)->first();
    }

    public function getIsPaidAttribute(): bool
    {
        return $this->status === 'paid';
    }

    public function getIsCashAttribute(): bool
    {
        return $this->payment_type === 'cash';
    }

    /**
     * Pesanan dibayar lewat KPK (Kredit Pembelanjaan Karyawan).
     *
     * KPK memakai payment_type 'cash' (tanpa payment gateway) tapi metode
     * 'kpk', jadi pengecekannya lewat kolom employee_nik.
     */
    public function getIsKpkAttribute(): bool
    {
        return $this->employee_nik !== null && $this->employee_nik !== '';
    }

    public function getIsVisitAttribute(): bool
    {
        return (bool) ($this->plan?->is_visit);
    }

    /**
     * Label status pesanan.
     *
     * 'failed' dipakai untuk pesanan yang DITOLAK admin (bukan kegagalan
     * sistem), jadi labelnya "Ditolak" supaya tidak menyesatkan.
     */
    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'unpaid' => 'Belum bayar',
            'paid' => 'Lunas',
            'failed' => 'Ditolak',
            'expired' => 'Kedaluwarsa',
            'refunded' => 'Dikembalikan',
            default => ucfirst((string) $this->status),
        };
    }

    /**
     * Varian badge untuk label di atas, supaya warna konsisten.
     */
    public function getStatusBadgeAttribute(): string
    {
        return match ($this->status) {
            'paid' => 'aq-badge-ok',
            'unpaid' => 'aq-badge-warn',
            'failed' => 'aq-badge-danger',
            'refunded' => 'aq-badge-danger',
            default => 'aq-badge-muted',
        };
    }

    public function getPaymentTypeLabelAttribute(): string
    {
        return match ($this->payment_type) {
            'cash' => 'Bayar di tempat',
            'manual' => 'Transfer manual',
            'tripay' => 'Tripay',
            default => ucfirst((string) $this->payment_type),
        };
    }

    /**
     * Label metode lengkap, mis. "Transfer manual — BCA Syariah".
     *
     * Untuk cash, jangan tampilkan nama bank: pesanan tunai tidak punya
     * rekening tujuan, dan kode metode lama bisa saja berisi kode bank.
     */
    public function getPaymentMethodLabelAttribute(): string
    {
        if ($this->is_kpk) {
            return 'KPK (Kredit Pembelanjaan Karyawan)';
        }

        if ($this->payment_type === 'cash') {
            return 'Bayar di tempat';
        }

        $method = $this->payment_method_detail;

        if ($method) {
            return $this->payment_type_label.' — '.$method->name;
        }

        $code = $this->payment_method_code;

        return $code
            ? $this->payment_type_label.' — '.ucfirst(str_replace('_', ' ', $code))
            : $this->payment_type_label;
    }
}
