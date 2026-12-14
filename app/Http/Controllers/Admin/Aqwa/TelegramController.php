<?php

namespace App\Http\Controllers\Admin\Aqwa;

use App\Http\Controllers\Controller;
use App\Models\Aqwa\AqwaSetting;
use App\Models\Aqwa\AqwaTelegramLog;
use App\Services\Aqwa\AqwaTelegramService;
use Illuminate\Http\Request;

/**
 * Pengaturan notifikasi Telegram AQWA.
 *
 * Semua nilai disimpan di aq_settings, jadi bisa diubah kapan saja tanpa
 * deploy ulang. Selama token & chat ID kosong, pengiriman dilewati dengan aman.
 */
class TelegramController extends Controller
{
    public function __construct(protected AqwaTelegramService $telegram) {}

    public function index()
    {
        $settings = [
            'bot_token' => (string) AqwaSetting::get('telegram_bot_token', ''),
            'bot_username' => (string) AqwaSetting::get('telegram_bot_username', ''),
            'admin_chat_id' => (string) AqwaSetting::get('telegram_admin_chat_id', ''),
            'developer_chat_id' => (string) AqwaSetting::get('telegram_developer_chat_id', ''),
            'admin_enabled' => (bool) AqwaSetting::get('telegram_admin_enabled', true),
            'developer_enabled' => (bool) AqwaSetting::get('telegram_developer_enabled', true),
            'error_alerts' => (bool) AqwaSetting::get('telegram_error_alerts', true),
        ];

        $logs = AqwaTelegramLog::latest('id')->limit(30)->get();

        $stats = [
            'sent' => AqwaTelegramLog::where('status', 'sent')->count(),
            'failed' => AqwaTelegramLog::where('status', 'failed')->count(),
            'skipped' => AqwaTelegramLog::where('status', 'skipped')->count(),
        ];

        return view('admin.aqwa.telegram.index', compact('settings', 'logs', 'stats'));
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'bot_token' => ['nullable', 'string', 'max:200'],
            'bot_username' => ['nullable', 'string', 'max:100'],
            'admin_chat_id' => ['nullable', 'string', 'max:60'],
            'developer_chat_id' => ['nullable', 'string', 'max:60'],
        ], [
            'bot_token.max' => 'Token bot terlalu panjang.',
            'admin_chat_id.max' => 'Chat ID grup admin terlalu panjang.',
            'developer_chat_id.max' => 'Chat ID grup developer terlalu panjang.',
        ]);

        AqwaSetting::put('telegram_bot_token', trim((string) ($data['bot_token'] ?? '')));
        AqwaSetting::put('telegram_bot_username', trim((string) ($data['bot_username'] ?? '')));
        AqwaSetting::put('telegram_admin_chat_id', trim((string) ($data['admin_chat_id'] ?? '')));
        AqwaSetting::put('telegram_developer_chat_id', trim((string) ($data['developer_chat_id'] ?? '')));

        AqwaSetting::put('telegram_admin_enabled', $request->boolean('admin_enabled'), 'boolean');
        AqwaSetting::put('telegram_developer_enabled', $request->boolean('developer_enabled'), 'boolean');
        AqwaSetting::put('telegram_error_alerts', $request->boolean('error_alerts'), 'boolean');

        return back()->with('success', 'Pengaturan Telegram disimpan.');
    }

    /**
     * Kirim pesan uji ke salah satu kanal.
     */
    public function test(Request $request)
    {
        $data = $request->validate([
            'channel' => ['required', 'in:admin,developer'],
        ]);

        $channel = $data['channel'];

        if (! $this->telegram->ready($channel)) {
            return back()->with(
                'error',
                'Belum siap: isi token bot dan Chat ID grup '.$channel.' lebih dulu, lalu simpan.'
            );
        }

        $ok = $this->telegram->send(
            $channel,
            implode("\n", [
                '<b>🔔 Tes notifikasi AQWA</b>',
                '',
                'Kalau pesan ini muncul, berarti bot dan grup <b>'.$channel.'</b> sudah terhubung.',
                '',
                '<i>'.now('Asia/Jakarta')->translatedFormat('d F Y, H:i').' WIB</i>',
            ]),
            'test'
        );

        return $ok
            ? back()->with('success', 'Pesan uji terkirim ke grup '.$channel.'. Cek grup Telegram Anda.')
            : back()->with('error', 'Pesan uji gagal dikirim. Lihat tabel log di bawah untuk alasannya.');
    }

    /**
     * Bersihkan log lama.
     */
    public function clearLogs()
    {
        AqwaTelegramLog::query()->delete();

        return back()->with('success', 'Log Telegram dibersihkan.');
    }
}
