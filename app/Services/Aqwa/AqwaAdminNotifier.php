<?php

namespace App\Services\Aqwa;

use App\Mail\AqwaAdminActionMail;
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
 * Semua pengiriman dibungkus try/catch supaya kegagalan email tidak pernah
 * menggagalkan aksi admin itu sendiri.
 */
class AqwaAdminNotifier
{
    public function __construct(protected AqwaMailService $mail) {}

    /**
     * URL halaman pesanan di project AQWA (situs member).
     *
     * Route-nya ada di project lain, jadi tidak bisa memakai route().
     * Diambil dari config aqwa.public_url supaya bisa dibedakan
     * lokal/production.
     */
    protected function orderUrl(AqwaOrder $order): string
    {
        return rtrim((string) config('aqwa.public_url', 'https://aqwa.sportainmentrabbani.id'), '/')
            .'/checkout/'.$order->reference;
    }

    /**
     * URL halaman KPK di project AQWA.
     */
    protected function kpkUrl(): string
    {
        return rtrim((string) config('aqwa.public_url', 'https://aqwa.sportainmentrabbani.id'), '/')
            .'/member/kpk';
    }

    /**
     * URL dashboard member di project AQWA.
     */
    protected function dashboardUrl(): string
    {
        return rtrim((string) config('aqwa.public_url', 'https://aqwa.sportainmentrabbani.id'), '/')
            .'/dashboard';
    }

    /**
     * URL halaman checkout (buat pesanan baru) di project AQWA.
     */
    protected function checkoutUrl(): string
    {
        return rtrim((string) config('aqwa.public_url', 'https://aqwa.sportainmentrabbani.id'), '/')
            .'/checkout';
    }

    /* ==================================================================
     | PESANAN
     | ================================================================== */

    /**
     * Pembayaran diverifikasi / pesanan lunas.
     */
    public function paymentVerified(AqwaOrder $order, ?AqwaMembership $membership = null): void
    {
        $order->loadMissing('user', 'plan');

        if (! $order->user) {
            return;
        }

        $rows = AqwaAdminActionMail::orderRows($order);

        if ($membership) {
            $rows[] = ['label' => 'Kode member', 'value' => (string) $membership->member_code];
            $rows[] = [
                'label' => 'Masa aktif',
                'value' => $membership->starts_at->translatedFormat('d M Y')
                    .' â€“ '.$membership->ends_at->translatedFormat('d M Y'),
            ];
        }

        $this->send($order->user, 'payment-verified', [
            'title' => 'Pembayaran kamu sudah diverifikasi',
            'intro' => 'pembayaran untuk pesanan di bawah ini sudah kami terima dan verifikasi.',
            'rows' => $rows,
            'actionLabel' => 'Lihat pesanan',
            'actionUrl' => $this->orderUrl($order),
            'tone' => 'success',
        ]);
    }

    /**
     * Pembayaran dibatalkan admin (salah verifikasi).
     */
    public function paymentCancelled(AqwaOrder $order, ?string $reason = null): void
    {
        $order->loadMissing('user', 'plan');

        if (! $order->user) {
            return;
        }

        $this->send($order->user, 'payment-cancelled', [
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

    /**
     * Pesanan ditolak admin.
     */
    public function orderRejected(AqwaOrder $order, ?string $reason = null): void
    {
        $order->loadMissing('user', 'plan');

        if (! $order->user) {
            return;
        }

        $this->send($order->user, 'order-rejected', [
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

    /**
     * Perpanjangan dibuat admin â€” member perlu menyelesaikan pembayaran.
     */
    public function renewalCreated(AqwaOrder $order): void
    {
        $order->loadMissing('user', 'plan');

        if (! $order->user) {
            return;
        }

        $rows = AqwaAdminActionMail::orderRows($order);

        if ($order->kpk_period) {
            $rows[] = ['label' => 'Periode tagihan', 'value' => (string) $order->kpk_period];
        }

        $this->send($order->user, 'membership-renewed', [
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

    /**
     * Membership langsung diaktifkan admin (mis. KPK sudah disetujui HCD).
     */
    public function membershipActivated(AqwaMembership $membership, ?string $note = null): void
    {
        $membership->loadMissing('user', 'plan');

        if (! $membership->user) {
            return;
        }

        $this->send($membership->user, 'membership-activated', [
            'title' => 'Membership kamu sudah aktif',
            'intro' => 'admin sudah mengaktifkan membership untuk kamu.',
            'rows' => [
                ['label' => 'Kode member', 'value' => (string) $membership->member_code],
                ['label' => 'Paket', 'value' => (string) ($membership->plan?->name ?? 'â€”')],
                [
                    'label' => 'Masa aktif',
                    'value' => $membership->starts_at->translatedFormat('d M Y')
                        .' â€“ '.$membership->ends_at->translatedFormat('d M Y'),
                ],
                ['label' => 'Durasi', 'value' => $membership->total_days.' hari'],
            ],
            'note' => $note,
            'actionLabel' => 'Buka dashboard',
            'actionUrl' => $this->dashboardUrl(),
            'tone' => 'success',
        ]);
    }

    /**
     * Status membership diubah admin (aktif / menunggu / kadaluwarsa / batal).
     */
    public function membershipStatusChanged(AqwaMembership $membership, string $oldStatus): void
    {
        $membership->loadMissing('user', 'plan');

        if (! $membership->user) {
            return;
        }

        $this->send($membership->user, 'membership-status', [
            'title' => 'Status membership kamu diperbarui',
            'intro' => 'admin mengubah status membership kamu.',
            'rows' => [
                ['label' => 'Kode member', 'value' => (string) $membership->member_code],
                ['label' => 'Paket', 'value' => (string) ($membership->plan?->name ?? 'â€”')],
                ['label' => 'Status sebelumnya', 'value' => ucfirst($oldStatus)],
                ['label' => 'Status sekarang', 'value' => $membership->status_label],
                [
                    'label' => 'Masa aktif',
                    'value' => $membership->starts_at->translatedFormat('d M Y')
                        .' â€“ '.$membership->ends_at->translatedFormat('d M Y'),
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

    /**
     * Relasi NIK disetujui admin.
     */
    public function relationApproved(AqwaEmployeeLink $link, ?string $note = null): void
    {
        $link->loadMissing('user');

        if (! $link->user) {
            return;
        }

        $this->send($link->user, 'relation-approved', [
            'title' => 'Relasi NIK kamu disetujui',
            'intro' => 'admin sudah menyetujui relasi NIK karyawan untuk akun kamu. '
                .'Kamu sekarang bisa memakai KPK untuk paket 1 Bulan.',
            'rows' => [
                ['label' => 'NIK', 'value' => (string) $link->nik],
                ['label' => 'Nama karyawan', 'value' => (string) ($link->employee_name ?? 'â€”')],
                ['label' => 'Hubungan', 'value' => $link->relationLabel()],
            ],
            'note' => $note,
            'actionLabel' => 'Lihat status KPK',
            'actionUrl' => $this->kpkUrl(),
            'tone' => 'success',
        ]);
    }

    /**
     * Relasi NIK ditolak admin.
     */
    public function relationRejected(AqwaEmployeeLink $link, ?string $note = null): void
    {
        $link->loadMissing('user');

        if (! $link->user) {
            return;
        }

        $this->send($link->user, 'relation-rejected', [
            'title' => 'Relasi NIK kamu ditolak',
            'intro' => 'admin belum bisa menyetujui relasi NIK karyawan untuk akun kamu.',
            'rows' => [
                ['label' => 'NIK', 'value' => (string) $link->nik],
                ['label' => 'Nama karyawan', 'value' => (string) ($link->employee_name ?? 'â€”')],
                ['label' => 'Hubungan', 'value' => $link->relationLabel()],
            ],
            'note' => $note,
            'actionLabel' => 'Lihat status KPK',
            'actionUrl' => $this->kpkUrl(),
            'tone' => 'danger',
        ]);
    }

    /* ==================================================================
     | INTERNAL
     | ================================================================== */

    /**
     * Kirim email dan jangan pernah melempar error ke pemanggil.
     *
     * @param  array{title: string, intro: string, rows?: array, note?: ?string, actionLabel?: ?string, actionUrl?: ?string, tone?: string}  $data
     */
    protected function send(AqwaUser $user, string $kind, array $data): void
    {
        $email = trim((string) $user->email);

        if ($email === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            Log::info('Notifikasi admin dilewati: email member tidak valid', [
                'user_id' => $user->id,
                'kind' => $kind,
            ]);

            return;
        }

        try {
            $this->mail->send($user, new AqwaAdminActionMail(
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
        }
    }
}
