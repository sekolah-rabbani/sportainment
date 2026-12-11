<?php

namespace App\Http\Controllers\Admin\Aqwa;

use App\Http\Controllers\Controller;
use App\Models\Aqwa\AqwaSetting;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * QR statis di pintu masuk gym.
 *
 * Kode disimpan di tabel aq_settings (key: gym_qr_code) supaya bisa diubah
 * dari admin tanpa deploy ulang. Member memindai QR ini dari halaman
 * presensi di project aqwa-stagging.
 */
class GymQrController extends Controller
{
    public const SETTING_KEY = 'gym_qr_code';

    public function index()
    {
        $code = $this->currentCode();

        return view('admin.aqwa.qr.index', [
            'code' => $code,
            'updatedAt' => AqwaSetting::where('key', self::SETTING_KEY)->value('updated_at'),
        ]);
    }

    /**
     * Simpan kode QR baru.
     */
    public function update(Request $request)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:60', 'regex:/^[A-Za-z0-9\-_]+$/'],
        ], [
            'code.required' => 'Kode QR wajib diisi.',
            'code.regex' => 'Kode hanya boleh huruf, angka, strip, dan garis bawah.',
        ]);

        AqwaSetting::put(self::SETTING_KEY, strtoupper(trim($data['code'])));

        return back()->with('success', 'Kode QR lokasi diperbarui. Cetak ulang poster dan ganti yang lama.');
    }

    /**
     * Generate kode acak baru.
     */
    public function regenerate()
    {
        $code = 'AQWA-GYM-'.strtoupper(Str::random(6));

        AqwaSetting::put(self::SETTING_KEY, $code);

        return back()->with('success', 'Kode QR baru dibuat: '.$code.'. Cetak ulang poster dan ganti yang lama.');
    }

    protected function currentCode(): string
    {
        $fromDb = AqwaSetting::get(self::SETTING_KEY);

        if (is_string($fromDb) && trim($fromDb) !== '') {
            return trim($fromDb);
        }

        return (string) config('aqwa.gym_qr_code', 'AQWA-GYM-GATE');
    }
}
