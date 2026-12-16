<?php

namespace App\Services\Aqwa;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Baca data karyawan Yayasan Rabbani dari database internal (HR).
 *
 * Hanya untuk baca. Database internal tidak pernah ditulis dari sini.
 */
class AqwaEmployeeService
{
    /**
     * Ambil data karyawan untuk sekumpulan NIK.
     *
     * @param  array<int, string>  $niks
     * @return array<string, object>  keyed by nik
     */
    public function byNiks(array $niks): array
    {
        $niks = array_values(array_unique(array_filter($niks)));

        if ($niks === []) {
            return [];
        }

        try {
            return DB::connection('internal')
                ->table('hr_karyawan')
                ->whereIn('nik', $niks)
                ->get()
                ->keyBy('nik')
                ->all();
        } catch (Throwable $e) {
            Log::warning('KPK: gagal membaca hr_karyawan', ['error' => $e->getMessage()]);

            return [];
        }
    }

    /**
     * Email karyawan untuk sekumpulan NIK.
     *
     * @param  array<int, string>  $niks
     * @return array<string, string>  keyed by nik
     */
    public function emailsByNiks(array $niks): array
    {
        $niks = array_values(array_unique(array_filter($niks)));

        if ($niks === []) {
            return [];
        }

        try {
            return DB::connection('internal')
                ->table('mst_email_karyawan')
                ->whereIn('nik', $niks)
                ->where('stat', 1)
                ->orderBy('updatedate')
                ->get()
                ->groupBy('nik')
                ->map(fn ($rows) => (string) $rows->last()->email)
                ->all();
        } catch (Throwable $e) {
            Log::warning('KPK: gagal membaca mst_email_karyawan', ['error' => $e->getMessage()]);

            return [];
        }
    }

    /**
     * Cari karyawan berdasarkan NIK atau nama (untuk kotak pencarian admin).
     *
     * @return array<int, object>
     */
    public function search(string $keyword, int $limit = 20): array
    {
        $keyword = trim($keyword);

        if ($keyword === '') {
            return [];
        }

        try {
            return DB::connection('internal')
                ->table('hr_karyawan')
                ->where(function ($q) use ($keyword) {
                    $q->where('nik', 'like', $keyword.'%')
                        ->orWhere('nama', 'like', '%'.$keyword.'%');
                })
                ->orderBy('nik')
                ->limit($limit)
                ->get()
                ->all();
        } catch (Throwable $e) {
            Log::warning('KPK: gagal mencari karyawan', ['error' => $e->getMessage()]);

            return [];
        }
    }
}
