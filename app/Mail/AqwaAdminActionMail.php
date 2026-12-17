<?php

namespace App\Mail;

use App\Models\Aqwa\AqwaOrder;
use App\Models\Aqwa\AqwaUser;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Satu email untuk semua pemberitahuan tindakan admin ke member.
 *
 * Dipakai supaya setiap aksi admin (verifikasi, pembatalan, penolakan,
 * perpanjangan, persetujuan relasi NIK) selalu memberi tahu member lewat
 * email — sebelumnya member tidak diberi tahu apa pun.
 *
 * Jenis yang didukung (lihat AqwaAdminNotifier):
 *   payment-verified, payment-cancelled, order-rejected,
 *   membership-renewed, membership-activated, membership-status,
 *   relation-approved, relation-rejected
 */
class AqwaAdminActionMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array<int, array{label: string, value: string}>  $rows
     */
    public function __construct(
        public AqwaUser $user,
        public string $kind,
        public string $title,
        public string $intro,
        public array $rows = [],
        public ?string $note = null,
        public ?string $actionLabel = null,
        public ?string $actionUrl = null,
        public string $tone = 'info',
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->title);
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.aqwa-admin-action',
            with: [
                'user' => $this->user,
                'kind' => $this->kind,
                'title' => $this->title,
                'intro' => $this->intro,
                'rows' => $this->rows,
                'note' => $this->note,
                'actionLabel' => $this->actionLabel,
                'actionUrl' => $this->actionUrl,
                'tone' => $this->tone,
                'whatsapp' => config('aqwa.whatsapp'),
            ],
        );
    }

    /**
     * Helper: bikin baris ringkasan dari pesanan.
     *
     * @return array<int, array{label: string, value: string}>
     */
    public static function orderRows(AqwaOrder $order, bool $withAmount = true): array
    {
        $rows = [
            ['label' => 'Referensi', 'value' => (string) $order->reference],
            ['label' => 'Paket', 'value' => (string) ($order->plan?->name ?? '—')],
        ];

        if ($withAmount) {
            $rows[] = ['label' => 'Total', 'value' => 'Rp'.number_format((int) $order->total, 0, ',', '.')];
        }

        $rows[] = ['label' => 'Metode', 'value' => $order->payment_method_label];

        return $rows;
    }
}
