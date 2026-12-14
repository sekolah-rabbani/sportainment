<?php

namespace App\Support;

use Illuminate\Mail\Mailables\Address;

/**
 * Identitas pengirim email AQWA yang dikirim dari web Sportainment utama.
 *
 * Alamat pengirim tetap memakai MAIL_FROM_ADDRESS milik Sportainment, tapi
 * namanya diberi awalan "[AQWA GYM] - " supaya penerima langsung tahu bahwa
 * email itu berkaitan dengan AQWA, bukan Sportainment.
 *
 * Pemakaian di Mailable:
 *   from: AqwaMailIdentity::from()
 */
class AqwaMailIdentity
{
    public const PREFIX = '[AQWA GYM] - ';

    /**
     * Alamat & nama pengirim untuk email AQWA.
     */
    public static function from(): Address
    {
        return new Address(
            (string) config('mail.from.address'),
            self::name()
        );
    }

    /**
     * Nama pengirim lengkap, mis. "[AQWA GYM] - SPORTAINMENT RABBANI".
     */
    public static function name(): string
    {
        $base = trim((string) config('mail.from.name'));

        // Jangan dobel kalau MAIL_FROM_NAME sudah diawali prefix.
        if (str_starts_with($base, self::PREFIX)) {
            return $base;
        }

        return self::PREFIX.$base;
    }
}
