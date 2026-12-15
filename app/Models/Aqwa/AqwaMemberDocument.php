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

        // Paksa locale Indonesia supaya nama bulan selalu bahasa Indonesia,
        // tidak bergantung pada APP_LOCALE di .env (admin memakai 'en').
        return $this->period_start->copy()->locale('id')->translatedFormat('d F Y')
            .' – '
            .$this->period_end->copy()->locale('id')->translatedFormat('d F Y');
    }

    /**
     * Nomor dokumen unik per transaksi.
     *
     * Format: INV/AQW/{bulan}/{tahun}/{order_id}
     * Contoh: INV/AQW/12/2026/59
     *
     * Sebelumnya hanya nomor urut per user (001, 002, ...) sehingga semua
     * member punya nomor yang sama.
     */
    public function getDocumentNumberAttribute(): string
    {
        $date = $this->issued_date ?? $this->created_at ?? now('Asia/Jakarta');

        $month = str_pad((string) $date->month, 2, '0', STR_PAD_LEFT);
        $year = $date->year;

        // Utamakan order_id supaya nomornya benar-benar unik per transaksi.
        $ref = $this->order_id ?: $this->id;

        return 'INV/AQW/'.$month.'/'.$year.'/'.$ref;
    }
}
