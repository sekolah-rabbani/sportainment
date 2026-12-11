<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class LapanganBlok extends Model
{
    protected $table = 'm_lapangan_blok';

    protected $guarded = ['id'];

    protected $casts = [
        'tgl_mulai' => 'date',
        'tgl_selesai' => 'date',
        'is_all_day' => 'boolean',
        'status' => 'boolean',
    ];

    public const TIPE = [
        'maintenance' => 'Maintenance',
        'internal' => 'Acara Internal',
        'sekolah' => 'Kerja Sama Sekolah',
        'event' => 'Event / Turnamen',
        'hold' => 'Hold Sementara',
    ];

    public function lapangan()
    {
        return $this->belongsTo(Lapangan::class, 'id_lapangan');
    }

    public function jenisLapangan()
    {
        return $this->belongsTo(JenisLapangan::class, 'id_jenis_lapang', 'id_lapang');
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status', 1);
    }

    public function scopeRentang(Builder $query, string $mulai, string $selesai): Builder
    {
        return $query->where('tgl_mulai', '<=', $selesai)
            ->where('tgl_selesai', '>=', $mulai);
    }

    public function labelTipe(): string
    {
        return self::TIPE[$this->tipe] ?? ucfirst($this->tipe);
    }

    public function labelTarget(): string
    {
        if ($this->lapangan) {
            return $this->lapangan->nama;
        }

        if ($this->id_jenis_lapang) {
            $jenis = JenisLapangan::query()
                ->where('id_lapang', $this->id_jenis_lapang)
                ->orderByDesc('is_arena')
                ->orderBy('id')
                ->first();

            if ($jenis) {
                return 'Semua '.$jenis->jenis_lapang;
            }
        }

        return 'Semua lapangan';
    }

    public function labelJam(): string
    {
        if ($this->is_all_day || ! $this->jam_mulai || ! $this->jam_selesai) {
            return 'Sepanjang hari';
        }

        return substr((string) $this->jam_mulai, 0, 5).'–'.substr((string) $this->jam_selesai, 0, 5);
    }
}
