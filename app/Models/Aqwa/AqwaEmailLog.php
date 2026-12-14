<?php

namespace App\Models\Aqwa;

use Illuminate\Database\Eloquent\Model;

/**
 * Log pengiriman email AQWA.
 * Tabel: aq_email_logs (dipakai bersama project aqwa)
 *
 * Dipakai juga oleh admin supaya email yang dipicu dari sini ikut tercatat
 * dan kegagalannya bisa dilihat.
 */
class AqwaEmailLog extends Model
{
    protected $table = 'aq_email_logs';

    protected $fillable = [
        'user_id',
        'to_email',
        'subject',
        'template',
        'status',
        'error',
        'sent_at',
    ];

    protected function casts(): array
    {
        return [
            'sent_at' => 'datetime',
        ];
    }
}
