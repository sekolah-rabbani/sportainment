<?php

namespace App\Models\Aqwa;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Arsip lampiran dokumen keanggotaan per transaksi.
 * Tabel: aq_member_documents
 *
 * File PDF tidak disimpan — hanya data, supaya bisa digenerate ulang.
 */
class AqwaMemberDocument extends Model
{
    protected $table = 'aq_member_documents';

    protected $fillable = [
        'user_id',
        'order_id',
        'membership_id',
        'type',
        'member_code_snapshot',
        'plan_name',
        'period_start',
        'period_end',
        'amount',
        'issued_date',
        'sequence',
    ];

    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'issued_date' => 'date',
            'amount' => 'integer',
            'sequence' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(AqwaUser::class, 'user_id');
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(AqwaOrder::class, 'order_id');
    }

    public function membership(): BelongsTo
    {
        return $this->belongsTo(AqwaMembership::class, 'membership_id');
    }

    public function getMemberCodeLabelAttribute(): string
    {
        $code = trim((string) $this->member_code_snapshot);

        return $code !== '' ? $code : 'NON MEMBERSHIP';
    }

    public function getIsVisitAttribute(): bool
    {
        return $this->type === 'visit';
    }

    public function getTypeLabelAttribute(): string
    {
        return $this->is_visit ? 'Kunjungan (Per Visit)' : 'Keanggotaan (Membership)';
    }

    public function getPeriodLabelAttribute(): string
    {
        if (! $this->period_start || ! $this->period_end) {
            return '—';
        }

        return $this->period_start->translatedFormat('d F Y')
            .' – '
            .$this->period_end->translatedFormat('d F Y');
    }

    public function getDocumentNumberAttribute(): string
    {
        return str_pad((string) $this->sequence, 3, '0', STR_PAD_LEFT);
    }
}
