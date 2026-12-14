<?php

namespace App\Models\Aqwa;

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
        'payment_date',
        'amount_note',
        'status',
        'payment_type',
        'payment_method',
        'payment_channel',
        'tripay_reference',
        'checkout_url',
        'proof_path',
        'paid_at',
        'claimed_paid_at',
        'verified_at',
        'verified_by',
        'verified_by_name',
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
            'expires_at' => 'datetime',
            'meta' => 'array',
            'amount' => 'integer',
            'base_amount' => 'integer',
            'discount' => 'integer',
            'unique_code' => 'integer',
            'fee' => 'integer',
            'total' => 'integer',
            'paid_amount' => 'integer',
            'payment_date' => 'date',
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

    public function plan(): BelongsTo
    {
        return $this->belongsTo(AqwaPlan::class, 'plan_id');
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

    public function getIsVisitAttribute(): bool
    {
        return (bool) ($this->plan?->is_visit);
    }

    public function getStatusLabelAttribute(): string
    {
        return match ($this->status) {
            'unpaid' => 'Belum bayar',
            'paid' => 'Lunas',
            'failed' => 'Gagal',
            'expired' => 'Kedaluwarsa',
            'refunded' => 'Dikembalikan',
            default => ucfirst($this->status),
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
     */
    public function getPaymentMethodLabelAttribute(): string
    {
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
