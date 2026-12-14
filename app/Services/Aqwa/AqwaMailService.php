<?php

namespace App\Services\Aqwa;

use App\Models\Aqwa\AqwaEmailLog;
use App\Models\Aqwa\AqwaUser;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Kirim email dari sisi admin dan catat hasilnya ke aq_email_logs.
 *
 * Sebelumnya email yang dipicu admin (mis. voucher referral) dikirim
 * langsung lewat Mail::to() tanpa dicatat, sehingga kegagalannya tidak
 * terlihat di mana pun. Sekarang setiap pengiriman punya baris log.
 */
class AqwaMailService
{
    /**
     * Kirim email ke member dan catat hasilnya.
     */
    public function send(AqwaUser $user, Mailable $mailable, string $template): bool
    {
        $log = AqwaEmailLog::create([
            'user_id' => $user->id,
            'to_email' => $user->email,
            'subject' => $mailable->envelope()->subject ?? '(tanpa subjek)',
            'template' => $template,
            'status' => 'queued',
        ]);

        try {
            Mail::to($user->email)->send($mailable);

            $log->update(['status' => 'sent', 'sent_at' => now()]);

            return true;
        } catch (Throwable $e) {
            Log::error('Email admin gagal dikirim', [
                'user_id' => $user->id,
                'template' => $template,
                'error' => $e->getMessage(),
            ]);

            $log->update([
                'status' => 'failed',
                'error' => mb_substr($e->getMessage(), 0, 500),
            ]);

            return false;
        }
    }
}
