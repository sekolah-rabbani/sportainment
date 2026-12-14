<?php

namespace App\Models\Aqwa;

use Illuminate\Database\Eloquent\Model;

/**
 * Log pengiriman pesan Telegram.
 * Tabel: aq_telegram_logs (dipakai bersama project aqwa)
 */
class AqwaTelegramLog extends Model
{
    protected $table = 'aq_telegram_logs';

    protected $fillable = [
        'channel',
        'event',
        'chat_id',
        'message',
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
