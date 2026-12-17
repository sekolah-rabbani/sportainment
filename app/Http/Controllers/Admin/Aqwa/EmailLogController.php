<?php

namespace App\Http\Controllers\Admin\Aqwa;

use App\Http\Controllers\Controller;
use App\Models\Aqwa\AqwaEmailLog;
use App\Models\Aqwa\AqwaUser;
use App\Services\Aqwa\AqwaAdminNotifier;
use Illuminate\Http\Request;

/**
 * Pemantauan email notifikasi ke member.
 *
 * Semua email yang dipicu admin (verifikasi, pembatalan, perpanjangan,
 * persetujuan relasi NIK) tercatat di aq_email_logs. Halaman ini dipakai
 * untuk memastikan member benar-benar menerima pemberitahuannya.
 */
class EmailLogController extends Controller
{
    public function index(Request $request)
    {
        $status = (string) $request->query('status', 'all');
        $keyword = trim((string) $request->query('q', ''));

        $logs = AqwaEmailLog::query()
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($keyword !== '', function ($q) use ($keyword) {
                $q->where(function ($sub) use ($keyword) {
                    $sub->where('to_email', 'like', '%'.$keyword.'%')
                        ->orWhere('subject', 'like', '%'.$keyword.'%')
                        ->orWhere('template', 'like', '%'.$keyword.'%');
                });
            })
            ->orderByDesc('id')
            ->paginate(30)
            ->withQueryString();

        $hitung = [
            'all' => AqwaEmailLog::count(),
            'sent' => AqwaEmailLog::where('status', 'sent')->count(),
            'failed' => AqwaEmailLog::where('status', 'failed')->count(),
            'queued' => AqwaEmailLog::where('status', 'queued')->count(),
        ];

        // Kegagalan terakhir, untuk peringatan di atas halaman.
        $lastFailure = AqwaEmailLog::where('status', 'failed')->orderByDesc('id')->first();

        return view('admin.aqwa.email.index', compact('logs', 'hitung', 'status', 'keyword', 'lastFailure'));
    }

    /**
     * Kirim ulang satu email yang gagal.
     *
     * Hanya untuk template notifikasi admin yang bisa dibangun ulang dari
     * data yang ada. Kalau data sumbernya sudah berubah, admin perlu
     * melakukan aksinya lagi.
     */
    public function retry(int $id)
    {
        $log = AqwaEmailLog::findOrFail($id);

        if ($log->status === 'sent') {
            return back()->with('info', 'Email ini sudah terkirim.');
        }

        $user = $log->user_id ? AqwaUser::find($log->user_id) : null;

        if (! $user) {
            return back()->with('error', 'Member untuk email ini tidak ditemukan, tidak bisa dikirim ulang.');
        }

        // Bangun ulang berdasarkan template.
        $notifier = app(AqwaAdminNotifier::class);
        $ok = $notifier->retryByTemplate($log, $user);

        return back()->with(
            $ok ? 'success' : 'error',
            $ok
                ? 'Email dikirim ulang ke '.$log->to_email.'.'
                : 'Gagal mengirim ulang. Periksa konfigurasi SMTP di server.'
        );
    }
}
