<?php

namespace App\Services\Aqwa;

use App\Models\Aqwa\AqwaGymClosure;
use App\Models\Aqwa\AqwaOperatingHour;
use Carbon\Carbon;

/**
 * Jam operasional gym untuk validasi jadwal sesi PT.
 *
 * Versi ringkas dari OperatingHoursService di project aqwa — hanya
 * bagian yang dibutuhkan admin console.
 */
class AqwaOperatingHoursService
{
    public function now(): Carbon
    {
        return Carbon::now('Asia/Jakarta');
    }

    /**
     * Jam buka & tutup untuk tanggal tertentu.
     *
     * @return array{open: ?string, close: ?string, label: ?string, is_closed: bool, note: ?string}
     */
    public function forDate(Carbon $date): array
    {
        $date = $date->copy();
        $dayIndex = (int) $date->dayOfWeekIso - 1; // 0 = Senin ... 6 = Minggu

        // Tutup penuh dari admin.
        $closure = AqwaGymClosure::query()
            ->active()
            ->onDate($date)
            ->where('is_all_day', true)
            ->first();

        if ($closure) {
            return [
                'open' => null,
                'close' => null,
                'label' => $closure->title,
                'is_closed' => true,
                'note' => $closure->title,
            ];
        }

        $rows = AqwaOperatingHour::query()->where('is_active', true)->orderBy('sort_order')->get();

        $match = null;

        foreach ($rows as $row) {
            $days = is_array($row->days) ? array_map('intval', $row->days) : [];

            if ($days === [] || in_array($dayIndex, $days, true)) {
                $match = $row;
                break;
            }
        }

        if (! $match) {
            return [
                'open' => null,
                'close' => null,
                'label' => null,
                'is_closed' => true,
                'note' => 'Tidak ada jam operasional untuk hari ini',
            ];
        }

        return [
            'open' => AqwaOperatingHour::normalizeTime($match->open_time) ?? '00:00',
            'close' => AqwaOperatingHour::normalizeTime($match->close_time) ?? '00:00',
            'label' => $match->label,
            'is_closed' => false,
            'note' => null,
        ];
    }

    /**
     * Apakah rentang jam berada di dalam jam operasional.
     *
     * @return array{ok: bool, message: ?string}
     */
    public function validateRange(Carbon $date, string $startTime, string $endTime): array
    {
        $info = $this->forDate($date);

        if ($info['is_closed']) {
            return [
                'ok' => false,
                'message' => 'Gym tutup pada tanggal tersebut'.($info['note'] ? ' ('.$info['note'].')' : '').'.',
            ];
        }

        $open = $this->minutes($info['open']);
        $close = $this->minutes($info['close']);
        $start = $this->minutes($startTime);
        $end = $this->minutes($endTime);

        if ($start === null || $end === null) {
            return ['ok' => false, 'message' => 'Jam sesi tidak valid.'];
        }

        if ($start < $open || $end > $close) {
            return [
                'ok' => false,
                'message' => 'Jam sesi harus di dalam jam operasional gym ('
                    .$this->format($info['open']).' – '.$this->format($info['close']).').',
            ];
        }

        return ['ok' => true, 'message' => null];
    }

    /**
     * "07:00" -> 420
     */
    protected function minutes(?string $time): ?int
    {
        $normalized = AqwaOperatingHour::normalizeTime($time);

        if ($normalized === null) {
            return null;
        }

        [$h, $m] = array_map('intval', explode(':', $normalized));

        return $h * 60 + $m;
    }

    /**
     * "07:00" -> "07.00"
     */
    protected function format(?string $time): string
    {
        return str_replace(':', '.', (string) $time);
    }
}
