<?php

namespace App\Rules;

use App\Support\PhoneNumber;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/**
 * Validasi nomor HP Indonesia.
 *
 * Menerima format apa pun yang bisa dinormalisasi ke 08xxx:
 *   +6281347034086, 6281347034086, 081347034086, 81347034086, 0813-4703-4086
 */
class PhoneNumberRule implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if ($value === null || trim((string) $value) === '') {
            return;
        }

        if (PhoneNumber::normalize((string) $value) === null) {
            $fail('Nomor HP tidak valid. Gunakan format 08xxxxxxxxxx.');
        }
    }
}
