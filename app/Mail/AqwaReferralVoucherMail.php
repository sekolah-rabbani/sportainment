<?php

namespace App\Mail;

use App\Models\Aqwa\AqwaUser;
use App\Models\Aqwa\AqwaVoucher;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Voucher referral untuk member yang mengajak teman (dikirim dari admin).
 */
class AqwaReferralVoucherMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public AqwaUser $user,
        public AqwaVoucher $voucher,
        public ?AqwaUser $referee = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Kamu dapat voucher referral dari AQWA',
            // Email ini dikirim dari web Sportainment utama tapi isinya
            // tentang AQWA, jadi nama pengirim diberi awalan.
            from: \App\Support\AqwaMailIdentity::from(),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.aqwa-referral-voucher',
            with: [
                'name' => $this->user->name,
                'voucher' => $this->voucher,
                'refereeName' => $this->referee?->name,
            ],
        );
    }
}
