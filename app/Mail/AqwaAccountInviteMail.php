<?php

namespace App\Mail;

use App\Models\Aqwa\AqwaUser;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Undangan atur password untuk akun AQWA yang dibuatkan admin.
 */
class AqwaAccountInviteMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public AqwaUser $user,
        public string $url,
        public ?string $createdBy = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Akun AQWA kamu sudah dibuat — atur password sekarang',
            from: \App\Support\AqwaMailIdentity::from(),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.aqwa-account-invite',
            with: [
                'name' => $this->user->name,
                'email' => $this->user->email,
                'url' => $this->url,
                'createdBy' => $this->createdBy,
            ],
        );
    }
}
