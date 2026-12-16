<?php

namespace App\Models\Aqwa;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Relasi NIK karyawan (DB internal HR) dengan akun AQWA.
 *
 * Satu NIK boleh dipakai maksimal 2 akun AQWA: karyawan itu sendiri dan
 * satu anggota keluarga. Data karyawan tidak disalin, hanya NIK.
 */
class AqwaEmployeeLink extends Model
{
    protected $table = 'aq_employee_links';

    protected $fillable = [
        'nik',
        'user_id',
        'relation',
        'employee_name',
        'employee_email',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(AqwaUser::class, 'user_id');
    }

    public function relationLabel(): string
    {
        return match ($this->relation) {
            'self' => 'Karyawan',
            'family' => 'Keluarga',
            default => ucfirst((string) $this->relation),
        };
    }
}
