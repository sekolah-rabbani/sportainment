<?php

namespace App\Models;

use Database\Factories\LapanganFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Lapangan extends Model
{
    /** @use HasFactory<LapanganFactory> */
    use HasFactory;

    protected $guarded = ['id'];

    protected $table = 'm_lapangan';

    protected $casts = [
        'status' => 'integer',
        'urutan' => 'integer',
    ];

    public function jenis()
    {
        // Data lama menyimpan id_lapang (bukan id) pada kolom id_jenis_lapang,
        // dan satu id_lapang bisa punya beberapa baris (mis. Badminton & Parkir).
        return $this->belongsTo(JenisLapangan::class, 'id_jenis_lapang', 'id_lapang');
    }

    /**
     * Label jenis yang deterministik: utamakan baris arena.
     */
    public function jenisLabel(): string
    {
        static $map = null;

        if ($map === null) {
            $map = JenisLapangan::query()
                ->orderByDesc('is_arena')
                ->orderBy('id')
                ->get()
                ->unique('id_lapang')
                ->keyBy('id_lapang');
        }

        return $map[(int) $this->id_jenis_lapang]->jenis_lapang ?? '—';
    }

    public function blok()
    {
        return $this->hasMany(LapanganBlok::class, 'id_lapangan');
    }

    public function labelStatus(): string
    {
        return (int) $this->status === 1 ? 'Aktif' : 'Nonaktif';
    }

    public function hargaUntuk(bool $weekend, int $sesi): int
    {
        $kolom = $weekend
            ? ($sesi < 10 ? 'harga_weekend_perjam_1' : 'harga_weekend_perjam_2')
            : ($sesi < 10 ? 'harga_weekday_perjam_1' : 'harga_weekday_perjam_2');

        return (int) ($this->{$kolom} ?? 0);
    }

    public static function get_lapangan($id)
    {
        $data = Lapangan::whereIn('id', [$id])->get();

        return $data;
    }

    public static function get_lapangan_by_id($id)
    {
        $data = Lapangan::where('id', $id)->first();

        return $data;
    }
}
