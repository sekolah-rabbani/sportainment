<?php

namespace App\Models;

use Database\Factories\JenisLapanganFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class JenisLapangan extends Model
{
    /** @use HasFactory<JenisLapanganFactory> */
    use HasFactory;

    protected $guarded = ['id'];

    protected $table = 'm_jenis_lapang';

    protected $casts = [
        'is_arena' => 'boolean',
    ];

    /**
     * Hanya jenis lapangan yang benar-benar disewakan (bukan area penunjang
     * seperti parkir). Dipakai untuk kartu aktivitas & filter kalender.
     */
    public function scopeRentable($query)
    {
        return $query->where('is_arena', 1);
    }

    /**
     * Daftar aktivitas yang bisa dibooking, digabung berdasarkan `id_lapang`.
     *
     * Futsal & Basket berbagi lapangan yang sama (id_lapang = 1), jadi hanya
     * satu kartu yang ditampilkan.
     */
    public static function rentableActivities()
    {
        return static::rentable()
            ->orderBy('id_lapang')
            ->orderBy('id')
            ->get()
            ->unique('id_lapang')
            ->values();
    }

    /**
     * Label tampilan untuk sebuah aktivitas.
     * Futsal/Basket digabung karena satu arena.
     */
    public function displayName(): string
    {
        if ((int) $this->id_lapang === 1) {
            return 'Futsal / Basket';
        }

        return (string) $this->jenis_lapang;
    }
}
