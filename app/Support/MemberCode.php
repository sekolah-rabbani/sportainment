<?php

namespace App\Support;

use App\Models\Aqwa\AqwaMembership;

/**
 * Format ID member AQWA:
 *
 *   AQW + {YYMM} + {2 karakter acak} + {I/A}
 *
 * Contoh:
 *   AQW2611K7I  → laki-laki (ikhwan), dibuat November 2026
 *   AQW2611P3A  → perempuan (akhwat), dibuat November 2026
 *
 * Huruf terakhir menunjukkan kategori:
 *   I = Ikhwan (laki-laki)
 *   A = Akhwat (perempuan)
 */
class MemberCode
{
    public const PREFIX = 'AQW';

    /**
     * Buat kode member baru yang unik.
     *
     * @param  string|null  $gender  'ikhwan' | 'akhwat'
     */
    public static function generate(?string $gender = null, ?\DateTimeInterface $at = null): string
    {
        $date = $at ? \Carbon\Carbon::parse($at) : \Carbon\Carbon::now('Asia/Jakarta');
        $suffix = self::genderSuffix($gender);

        $attempts = 0;

        do {
            $code = self::PREFIX
                .$date->format('ym')
                .self::randomChars(2)
                .$suffix;

            $attempts++;
        } while (self::exists($code) && $attempts < 50);

        return $code;
    }

    /**
     * Huruf akhir sesuai kategori.
     */
    public static function genderSuffix(?string $gender): string
    {
        return match ($gender) {
            'ikhwan' => 'I',
            'akhwat' => 'A',
            default => 'I',
        };
    }

    /**
     * Dua karakter acak: huruf besar atau angka.
     */
    protected static function randomChars(int $length = 2): string
    {
        $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789';
        $out = '';

        for ($i = 0; $i < $length; $i++) {
            $out .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return $out;
    }

    /**
     * Cek apakah kode sudah dipakai.
     */
    protected static function exists(string $code): bool
    {
        return AqwaMembership::query()->where('member_code', $code)->exists();
    }

    /**
     * Validasi format kode (tanpa cek keunikan).
     */
    public static function isValidFormat(string $code): bool
    {
        return (bool) preg_match('/^AQW\d{4}[A-Z0-9]{2}[IA]$/', $code);
    }
}
