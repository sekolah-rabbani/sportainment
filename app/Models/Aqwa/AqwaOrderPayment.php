<?php

namespace App\Models\Aqwa;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Satu baris pembayaran pada sebuah pesanan AQWA.
 * Tabel: aq_order_payments (dipakai bersama project aqwa)
 *
 * Satu pesanan bisa punya beberapa baris (split payment), mis.
 * Rp200.000 tunai + Rp350.000 transfer.
 */
class AqwaOrderPayment extends Model
{
    protected $table = 'aq_order_payments';

    protected $fillable = [
        'order_id',
        'method_code',
        'method_name',
        'payment_type',
        'amount',
        'paid_at',
        'received_by_name',
        'note',
        'proof_path',
        'status',
        'is_legacy',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'paid_at' => 'date',
            'is_legacy' => 'boolean',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(AqwaOrder::class, 'order_id');
    }

    public function getMethodLabelAttribute(): string
    {
        if ($this->method_name) {
            return $this->method_name;
        }

        if ($this->method_code) {
            return ucfirst(str_replace('_', ' ', $this->method_code));
        }

        return match ($this->payment_type) {
            'cash' => 'Bayar di tempat',
            'manual' => 'Transfer manual',
            'tripay' => 'Tripay',
            'qris_static' => 'QRIS',
            'employee_credit' => 'Kredit karyawan',
            default => ucfirst((string) $this->payment_type),
        };
    }
}
