<?php

namespace App\Support;

/**
 * Normalisasi nomor HP Indonesia ke format 08xxxxxxxxxx.
 *
 * Contoh:
 *   +6281347034086  → 081347034086
 *   6281347034086   → 081347034086
 *   081347034086    → 081347034086
 *   81347034086     → 081347034086
 *   0813-4703-4086  → 081347034086
 *   +62 813 4703 4086 → 081347034086
 */
class PhoneNumber
{
    /**
     * Normalisasi ke format 08xxx. Mengembalikan null kalau tidak valid.
     */
    public static function normalize(?string $phone): ?string
    {
        if ($phone === null) {
            return null;
        }

        // Buang semua karakter selain angka.
        $digits = preg_replace('/\D/', '', $phone);

        if ($digits === null || $digits === '') {
            return null;
        }

        // Buang awalan 62 (kode negara Indonesia).
        if (str_starts_with($digits, '62')) {
            $digits = substr($digits, 2);
        }

        // Buang awalan 0 berulang (mis. 00813...).
        $digits = ltrim($digits, '0');

        if ($digits === '') {
            return null;
        }

        // Nomor Indonesia diawali 8 setelah awalan 0.
        if (! str_starts_with($digits, '8')) {
            return null;
        }

        $normalized = '0'.$digits;

        // Panjang wajar: 10–15 digit (08 + 8..13 digit).
        if (strlen($normalized) < 10 || strlen($normalized) > 15) {
            return null;
        }

        return $normalized;
    }

    /**
     * Sama seperti normalize(), tapi mengembalikan nilai asli kalau tidak valid.
     * Dipakai untuk migrasi data lama agar tidak menghilangkan data.
     */
    public static function normalizeOrKeep(?string $phone): ?string
    {
        if ($phone === null || trim($phone) === '') {
            return $phone;
        }

        return self::normalize($phone) ?? $phone;
    }

    /**
     * Format untuk ditampilkan: 0813-4703-4086.
     */
    public static function format(?string $phone): ?string
    {
        $normalized = self::normalize($phone);

        if ($normalized === null) {
            return $phone;
        }

        $parts = str_split($normalized, 4);

        return implode('-', $parts);
    }

    /**
     * Format internasional: +6281347034086.
     */
    public static function toInternational(?string $phone): ?string
    {
        $normalized = self::normalize($phone);

        if ($normalized === null) {
            return $phone;
        }

        return '+62'.substr($normalized, 1);
    }

    /**
     * Nomor untuk tautan wa.me (tanpa + dan tanpa 0 di depan).
     */
    public static function toWhatsApp(?string $phone): ?string
    {
        $normalized = self::normalize($phone);

        if ($normalized === null) {
            return null;
        }

        return '62'.substr($normalized, 1);
    }
}
