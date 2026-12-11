<?php

namespace App\Models\Aqwa;

use Illuminate\Database\Eloquent\Model;

/**
 * Pengaturan aplikasi AQWA (key-value).
 * Tabel: aq_settings
 *
 * Dipakai bersama dengan project aqwa-stagging.
 */
class AqwaSetting extends Model
{
    protected $table = 'aq_settings';

    protected $fillable = ['key', 'value', 'type'];

    public static function get(string $key, mixed $default = null): mixed
    {
        $row = static::query()->where('key', $key)->first();

        if (! $row) {
            return $default;
        }

        return match ($row->type) {
            'integer' => (int) $row->value,
            'boolean' => (bool) $row->value,
            'json' => json_decode((string) $row->value, true),
            default => $row->value,
        };
    }

    public static function put(string $key, mixed $value, string $type = 'string'): void
    {
        $stored = match ($type) {
            'json' => json_encode($value),
            'boolean' => $value ? '1' : '0',
            default => (string) $value,
        };

        static::updateOrCreate(
            ['key' => $key],
            ['value' => $stored, 'type' => $type]
        );
    }
}
