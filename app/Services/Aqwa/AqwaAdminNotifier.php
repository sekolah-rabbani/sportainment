<?php

namespace App\Services\Aqwa;

use App\Mail\AqwaAdminActionMail;
use App\Models\Aqwa\AqwaEmailLog;
use App\Models\Aqwa\AqwaEmployeeLink;
use App\Models\Aqwa\AqwaMembership;
use App\Models\Aqwa\AqwaOrder;
use App\Models\Aqwa\AqwaUser;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Pemberitahuan email untuk SETIAP tindakan admin terhadap akun member.
 *
 * Sebelumnya member tidak diberi tahu apa pun saat admin memverifikasi
 * pembayaran, membatalkan, menolak, memperpanjang, atau menyetujui relasi
 * NIK. Sekarang semua aksi itu mengirim email dan tercatat di aq_email_logs.
 *
 * Semua method mengembalikan bool: true kalau email benar-benar terkirim.
 * Kegagalan tidak pernah dilempar ke pemanggil supaya aksi admin tetap
 * berhasil walau SMTP bermasalah.
 */
class AqwaAdminNotifier
{
    public function __construct(protected AqwaMailService $mail) {}

    /* ==================================================================
     | URL (halaman member ada di project AQWA, bukan di sini)
     | ================================================================== */

    protected function baseUrl(): string
    {
        return rtrim((string) config('aqwa.public_url', 'https://aqwa.sportainmentrabbani.id'), '/');
    }

    protected function orderUrl(AqwaOrder $order): string
    {
        return $this->baseUrl().'/checkout/'.$order->reference;
    }

    protected function kpkUrl(): string
    {
        return $this->baseUrl().'/member/kpk';
    }

    protected function dashboardUrl(): string
    {
        return $this->baseUrl().'/dashboard';
    }

    protected function checkoutUrl(): string
    {
        return $this->baseUrl().'/checkout';
    }

    /* ==================================================================
     | PESANAN
     | ================================================================== */

    public function paymentVerified(AqwaOrder $order, ?AqwaMembership $membership = null): bool
    {
        $order->loadMissing('user', 'plan');

        if (! $order->user) {
            return false;
        }

        $rows = AqwaAdminActionMail::orderRows($order);

        if ($membership) {
            $rows[] = ['label' => 'Kode member', 'value' => (string) $membership->member_code];
            $rows[] = [
                'label' => 'Masa aktif',
                'value' => $membership->starts_at->translatedFormat('d M Y')
                    .' - '.$membership->ends_at->translatedFormat('d M Y'),
            ];
        }

        return $this->send($order->user, 'payment-verified', [
            'title' => 'Pembayaran kamu sudah diverifikasi',
            'intro' => 'pembayaran untuk pesanan di bawah ini sudah kami terima dan verifikasi.',
            'rows' => $rows,
            'actionLabel' => 'Lihat pesanan',
            'actionUrl' => $this->orderUrl($order),
            'tone' => 'success',
        ]);
    }

    public function paymentCancelled(AqwaOrder $order, ?string $reason = null): bool
    {
        $order->loadMissing('user', 'plan');

        if (! $order->user) {
            return false;
        }

        return $this->send($order->user, 'payment-cancelled', [
            'title' => 'Pembayaran pesanan dibatalkan',
            'intro' => 'pembayaran untuk pesanan di bawah ini dibatalkan oleh admin, '
                .'sehingga pesanan kembali berstatus belum dibayar.',
            'rows' => AqwaAdminActionMail::orderRows($order),
            'note' => $reason,
            'actionLabel' => 'Bayar ulang',
            'actionUrl' => $this->orderUrl($order),
            'tone' => 'warning',
        ]);
    }

    public function orderRejected(AqwaOrder $order, ?string $reason = null): bool
    {
        $order->loadMissing('user', 'plan');

        if (! $order->user) {
            return false;
        }

        return $this->send($order->user, 'order-rejected', [
            'title' => 'Pesanan kamu ditolak',
            'intro' => 'pesanan di bawah ini tidak bisa kami proses.',
            'rows' => AqwaAdminActionMail::orderRows($order),
            'note' => $reason,
            'actionLabel' => 'Buat pesanan baru',
            'actionUrl' => $this->checkoutUrl(),
            'tone' => 'danger',
        ]);
    }

    /* ==================================================================
     | MEMBERSHIP
     | ================================================================== */

    public function renewalCreated(AqwaOrder $order): bool
    {
        $order->loadMissing('user', 'plan');

        if (! $order->user) {
            return false;
        }

        $rows = AqwaAdminActionMail::orderRows($order);

        if ($order->kpk_period) {
            $rows[] = ['label' => 'Periode tagihan', 'value' => (string) $order->kpk_period];
        }

        return $this->send($order->user, 'membership-renewed', [
            'title' => 'Perpanjangan membership sudah dibuat',
            'intro' => 'admin sudah membuatkan perpanjangan membership untuk kamu. '
                .'Silakan selesaikan pembayaran supaya masa aktif langsung bertambah.',
            'rows' => $rows,
            'note' => $order->admin_note,
            'actionLabel' => 'Selesaikan pembayaran',
            'actionUrl' => $this->orderUrl($order),
            'tone' => 'info',
        ]);
    }

    public function membershipActivated(AqwaMembership $membership, ?string $note = null): bool
    {
        $membership->loadMissing('user', 'plan');

        if (! $membership->user) {
            return false;
        }

        return $this->send($membership->user, 'membership-activated', [
            'title' => 'Membership kamu sudah aktif',
            'intro' => 'admin sudah mengaktifkan membership untuk kamu.',
            'rows' => [
                ['label' => 'Kode member', 'value' => (string) $membership->member_code],
                ['label' => 'Paket', 'value' => (string) ($membership->plan?->name ?? '-')],
                [
                    'label' => 'Masa aktif',
                    'value' => $membership->starts_at->translatedFormat('d M Y')
                        .' - '.$membership->ends_at->translatedFormat('d M Y'),
                ],
                ['label' => 'Durasi', 'value' => $membership->total_days.' hari'],
            ],
            'note' => $note,
            'actionLabel' => 'Buka dashboard',
            'actionUrl' => $this->dashboardUrl(),
            'tone' => 'success',
        ]);
    }

    public function membershipStatusChanged(AqwaMembership $membership, string $oldStatus): bool
    {
        $membership->loadMissing('user', 'plan');

        if (! $membership->user) {
            return false;
        }

        return $this->send($membership->user, 'membership-status', [
            'title' => 'Status membership kamu diperbarui',
            'intro' => 'admin mengubah status membership kamu.',
            'rows' => [
                ['label' => 'Kode member', 'value' => (string) $membership->member_code],
                ['label' => 'Paket', 'value' => (string) ($membership->plan?->name ?? '-')],
                ['label' => 'Status sebelumnya', 'value' => ucfirst($oldStatus)],
                ['label' => 'Status sekarang', 'value' => $membership->status_label],
                [
                    'label' => 'Masa aktif',
                    'value' => $membership->starts_at->translatedFormat('d M Y')
                        .' - '.$membership->ends_at->translatedFormat('d M Y'),
                ],
            ],
            'actionLabel' => 'Buka dashboard',
            'actionUrl' => $this->dashboardUrl(),
            'tone' => $membership->status === 'cancelled' ? 'danger' : 'info',
        ]);
    }

    /* ==================================================================
     | RELASI NIK (KPK)
     | ================================================================== */

    public function relationApproved(AqwaEmployeeLink $link, ?string $note = null): bool
    {
        $link->loadMissing('user');

        if (! $link->user) {
            return false;
        }

        return $this->send($link->user, 'relation-approved', [
            'title' => 'Relasi NIK kamu disetujui',
            'intro' => 'admin sudah menyetujui relasi NIK karyawan untuk akun kamu. '
                .'Kamu sekarang bisa memakai KPK untuk paket 1 Bulan.',
            'rows' => [
                ['label' => 'NIK', 'value' => (string) $link->nik],
                ['label' => 'Nama karyawan', 'value' => (string) ($link->employee_name ?? '-')],
                ['label' => 'Hubungan', 'value' => $link->relationLabel()],
            ],
            'note' => $note,
            'actionLabel' => 'Lihat status KPK',
            'actionUrl' => $this->kpkUrl(),
            'tone' => 'success',
        ]);
    }

    public function relationRejected(AqwaEmployeeLink $link, ?string $note = null): bool
    {
        $link->loadMissing('user');

        if (! $link->user) {
            return false;
        }

        return $this->send($link->user, 'relation-rejected', [
            'title' => 'Relasi NIK kamu ditolak',
            'intro' => 'admin belum bisa menyetujui relasi NIK karyawan untuk akun kamu.',
            'rows' => [
                ['label' => 'NIK', 'value' => (string) $link->nik],
                ['label' => 'Nama karyawan', 'value' => (string) ($link->employee_name ?? '-')],
                ['label' => 'Hubungan', 'value' => $link->relationLabel()],
            ],
            'note' => $note,
            'actionLabel' => 'Lihat status KPK',
            'actionUrl' => $this->kpkUrl(),
            'tone' => 'danger',
        ]);
    }

    /* ==================================================================
     | KIRIM ULANG
     | ================================================================== */

    /**
     * Kirim ulang email yang gagal berdasarkan template-nya.
     *
     * Hanya template notifikasi admin yang didukung. Template lain
     * (mis. reset password) butuh token baru, tidak bisa dibangun ulang.
     */
    public function retryByTemplate(AqwaEmailLog $log, AqwaUser $user): bool
    {
        $order = AqwaOrder::with('user', 'plan')
            ->where('user_id', $user->id)
            ->orderByDesc('id')
            ->first();

        $membership = AqwaMembership::with('user', 'plan')
            ->where('user_id', $user->id)
            ->orderByDesc('id')
            ->first();

        $link = AqwaEmployeeLink::with('user')
            ->where('user_id', $user->id)
            ->first();

        return match ((string) $log->template) {
            'admin-payment-verified' => $order ? $this->paymentVerified($order, $membership) : false,
            'admin-payment-cancelled' => $order ? $this->paymentCancelled($order, $order->cancel_reason) : false,
            'admin-order-rejected' => $order ? $this->orderRejected($order, $order->admin_note) : false,
            'admin-membership-renewed' => $order ? $this->renewalCreated($order) : false,
            'admin-membership-activated' => $membership ? $this->membershipActivated($membership) : false,
            'admin-membership-status' => $membership ? $this->membershipStatusChanged($membership, (string) $membership->status) : false,
            'admin-relation-approved' => $link ? $this->relationApproved($link, $link->review_note) : false,
            'admin-relation-rejected' => $link ? $this->relationRejected($link, $link->review_note) : false,
            default => false,
        };
    }

    /* ==================================================================
     | INTERNAL
     | ================================================================== */

    /**
     * Kirim email dan jangan pernah melempar error ke pemanggil.
     *
     * @param  array{title: string, intro: string, rows?: array, note?: ?string, actionLabel?: ?string, actionUrl?: ?string, tone?: string}  $data
     */
    protected function send(AqwaUser $user, string $kind, array $data): bool
    {
        $email = trim((string) $user->email);

        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Log::info('Notifikasi admin dilewati: email member tidak valid', [
                'user_id' => $user->id,
                'kind' => $kind,
            ]);

            return false;
        }

        try {
            return $this->mail->send($user, new AqwaAdminActionMail(
                user: $user,
                kind: $kind,
                title: $data['title'],
                intro: $data['intro'],
                rows: $data['rows'] ?? [],
                note: $data['note'] ?? null,
                actionLabel: $data['actionLabel'] ?? null,
                actionUrl: $data['actionUrl'] ?? null,
                tone: $data['tone'] ?? 'info',
            ), 'admin-'.$kind);
        } catch (Throwable $e) {
            Log::warning('Notifikasi admin gagal dikirim', [
                'user_id' => $user->id,
                'kind' => $kind,
                'error' => $e->getMessage(),
            ]);

            return false;
        }
    }
}
