<?php

namespace App\Services\Aqwa;

use App\Models\Aqwa\AqwaSetting;
use App\Models\Aqwa\AqwaTelegramLog;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Kirim pesan ke grup Telegram lewat Bot API (sisi admin).
 *
 * Kredensial dibaca dari aq_settings supaya bisa diubah dari halaman admin:
 *
 *   telegram_bot_token          token dari @BotFather
 *   telegram_admin_chat_id      group ID info operasional
 *   telegram_developer_chat_id  group ID error & log teknis
 *   telegram_admin_enabled      saklar kanal admin
 *   telegram_developer_enabled  saklar kanal developer
 *   telegram_error_alerts       kirim error aplikasi ke developer
 *
 * Kalau token/chat ID kosong, pengiriman dilewati dengan aman.
 */
class AqwaTelegramService
{
    public const CHANNEL_ADMIN = 'admin';

    public const CHANNEL_DEVELOPER = 'developer';

    public function send(string $channel, string $text, ?string $event = null): bool
    {
        $chatId = $this->chatIdFor($channel);

        $log = AqwaTelegramLog::create([
            'channel' => $channel,
            'event' => $event,
            'chat_id' => $chatId,
            'message' => $text,
            'status' => 'queued',
        ]);

        if (! $this->enabled($channel)) {
            $log->update(['status' => 'skipped', 'error' => 'Kanal dimatikan di pengaturan.']);

            return false;
        }

        $token = trim((string) AqwaSetting::get('telegram_bot_token', ''));

        if ($token === '' || $chatId === '') {
            $log->update([
                'status' => 'skipped',
                'error' => $token === ''
                    ? 'Token bot Telegram belum diisi.'
                    : 'Chat ID grup belum diisi.',
            ]);

            return false;
        }

        try {
            $response = Http::timeout(10)
                ->asForm()
                ->post("https://api.telegram.org/bot{$token}/sendMessage", [
                    'chat_id' => $chatId,
                    'text' => $text,
                    'parse_mode' => 'HTML',
                    'disable_web_page_preview' => true,
                ]);

            if ($response->successful() && $response->json('ok') === true) {
                $log->update(['status' => 'sent', 'sent_at' => now()]);

                return true;
            }

            $log->update([
                'status' => 'failed',
                'error' => mb_substr((string) ($response->json('description') ?? $response->body()), 0, 500),
            ]);

            return false;
        } catch (Throwable $e) {
            $log->update([
                'status' => 'failed',
                'error' => mb_substr($e->getMessage(), 0, 500),
            ]);

            Log::warning('Telegram gagal dikirim', [
                'channel' => $channel,
                'event' => $event,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }

    public function toAdmin(string $text, ?string $event = null): bool
    {
        return $this->send(self::CHANNEL_ADMIN, $text, $event);
    }

    public function toDeveloper(string $text, ?string $event = null): bool
    {
        return $this->send(self::CHANNEL_DEVELOPER, $text, $event);
    }

    /**
     * Kirim error aplikasi ke grup developer (kalau diaktifkan).
     */
    public function alertError(Throwable $e, array $context = []): bool
    {
        if (! (bool) AqwaSetting::get('telegram_error_alerts', true)) {
            return false;
        }

        $lines = [
            '<b>⚠️ Error Admin Sportainment</b>',
            '',
            '<b>Pesan</b>: '.$this->escape(mb_substr($e->getMessage(), 0, 400)),
            '<b>Jenis</b>: '.$this->escape(class_basename($e)),
            '<b>Lokasi</b>: '.$this->escape(basename($e->getFile()).':'.$e->getLine()),
        ];

        if ($context !== []) {
            $lines[] = '';
            $lines[] = '<b>Konteks</b>';

            foreach ($context as $key => $value) {
                $lines[] = '• '.$this->escape((string) $key).': '.$this->escape(mb_substr((string) $value, 0, 200));
            }
        }

        $lines[] = '';
        $lines[] = '<i>'.now('Asia/Jakarta')->translatedFormat('d F Y, H:i').' WIB</i>';

        return $this->toDeveloper(implode("\n", $lines), 'error');
    }

    public function ready(string $channel = self::CHANNEL_ADMIN): bool
    {
        return $this->enabled($channel)
            && trim((string) AqwaSetting::get('telegram_bot_token', '')) !== ''
            && $this->chatIdFor($channel) !== '';
    }

    public function chatIdFor(string $channel): string
    {
        $key = $channel === self::CHANNEL_DEVELOPER
            ? 'telegram_developer_chat_id'
            : 'telegram_admin_chat_id';

        return trim((string) AqwaSetting::get($key, ''));
    }

    protected function enabled(string $channel): bool
    {
        $key = $channel === self::CHANNEL_DEVELOPER
            ? 'telegram_developer_enabled'
            : 'telegram_admin_enabled';

        return (bool) AqwaSetting::get($key, true);
    }

    public function escape(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
