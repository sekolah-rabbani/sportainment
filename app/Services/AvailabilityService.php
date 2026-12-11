<?php

namespace App\Services;

use App\Models\Lapangan;
use App\Models\LapanganBlok;
use App\Models\OrderDetail;
use App\Models\Sesi;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Satu sumber kebenaran status ketersediaan slot.
 *
 * Dipakai oleh kalender publik, halaman detail lapangan, dan admin.
 * Urutan prioritas status:
 *   1. Lapangan nonaktif                              -> closed
 *   2. Blokir (maintenance/internal/sekolah/event/hold) -> sesuai tipe blok
 *   3. Booking pending/approved                       -> pending / booked
 *   4. Waktu sudah lewat                              -> past
 *   5. Selain itu                                     -> available
 */
class AvailabilityService
{
    public const STATUS_LABEL = [
        'available' => 'Tersedia',
        'pending' => 'Menunggu konfirmasi',
        'booked' => 'Sudah dipesan',
        'past' => 'Sudah lewat',
        'maintenance' => 'Maintenance',
        'internal' => 'Acara internal',
        'sekolah' => 'Kerja sama sekolah',
        'event' => 'Event',
        'hold' => 'Hold',
        'closed' => 'Tutup',
    ];

    /** Status yang tidak boleh dipesan pengunjung. */
    public const BLOCKING = [
        'pending', 'booked', 'past', 'maintenance', 'internal',
        'sekolah', 'event', 'hold', 'closed',
    ];

    public function now(): Carbon
    {
        return Carbon::now('Asia/Jakarta');
    }

    /**
     * Slot untuk rentang tanggal.
     */
    public function forRange(Carbon $start, Carbon $end, ?int $lapanganId = null): array
    {
        $start = $start->copy()->startOfDay();
        $end = $end->copy()->endOfDay();

        $now = $this->now();
        $today = $now->toDateString();
        $nowTime = $now->format('H:i:s');

        $lapangan = Lapangan::query()
            ->when($lapanganId, fn ($q) => $q->where('id', $lapanganId))
            ->orderBy('urutan')
            ->orderBy('id')
            ->get();

        $sesi = Sesi::query()->where('status', 1)->orderByRaw('CAST(sesi AS UNSIGNED)')->get();

        $bookings = $this->bookingMap($start, $end);
        $blok = $this->blokList($start, $end);

        $days = [];
        $cursor = $start->copy();

        while ($cursor->lte($end)) {
            $dateStr = $cursor->toDateString();
            $slots = [];

            foreach ($lapangan as $lap) {
                foreach ($sesi as $s) {
                    $jamMulai = substr((string) $s->jam_mulai, 0, 5);
                    $jamSelesai = substr((string) $s->jam_selesai, 0, 5);

                    [$status, $meta] = $this->resolve(
                        $lap,
                        $s,
                        $dateStr,
                        $jamMulai,
                        $jamSelesai,
                        $today,
                        $nowTime,
                        $bookings,
                        $blok
                    );

                    $slots[] = [
                        'lapangan_id' => (int) $lap->id,
                        'lapangan' => $lap->nama,
                        'jenis_id' => (int) $lap->id_jenis_lapang,
                        'sesi_id' => (int) $s->id,
                        'sesi' => $s->sesi,
                        'jam_mulai' => $jamMulai,
                        'jam_selesai' => $jamSelesai,
                        'status' => $status,
                        'status_label' => self::STATUS_LABEL[$status] ?? ucfirst($status),
                        'booking_id' => $meta['booking_id'] ?? null,
                        'blok_id' => $meta['blok_id'] ?? null,
                        'keterangan' => $meta['keterangan'] ?? null,
                    ];
                }
            }

            $days[] = [
                'date' => $dateStr,
                'label' => $cursor->locale('id')->isoFormat('ddd'),
                'day' => $cursor->day,
                'month' => $cursor->locale('id')->isoFormat('MMM'),
                'is_today' => $dateStr === $today,
                'is_past' => $dateStr < $today,
                'slots' => $slots,
            ];

            $cursor->addDay();
        }

        return [
            'start' => $start->toDateString(),
            'end' => $end->toDateString(),
            'today' => $today,
            'now' => $now->format('H:i'),
            'days' => $days,
        ];
    }

    /**
     * Status satu slot.
     *
     * @return array{0:string,1:array}
     */
    public function resolve(
        Lapangan $lap,
        Sesi $sesi,
        string $dateStr,
        string $jamMulai,
        string $jamSelesai,
        string $today,
        string $nowTime,
        array $bookings,
        Collection $blok
    ): array {
        if ((int) $lap->status !== 1) {
            return ['closed', ['keterangan' => 'Lapangan sedang tidak dioperasikan']];
        }

        $blokir = $this->matchBlok($blok, $lap, $dateStr, $jamMulai, $jamSelesai);

        if ($blokir) {
            return [
                $blokir->tipe,
                [
                    'blok_id' => $blokir->id,
                    'keterangan' => $blokir->judul,
                ],
            ];
        }

        $key = $dateStr.'|'.$lap->id.'|'.$sesi->id;

        if (isset($bookings[$key])) {
            $row = $bookings[$key];

            return [
                (int) $row->status_approval === 2 ? 'booked' : 'pending',
                ['booking_id' => $row->id_booking],
            ];
        }

        $isPast = $dateStr < $today
            || ($dateStr === $today && substr((string) $sesi->jam_mulai, 0, 8) <= $nowTime);

        if ($isPast) {
            return ['past', []];
        }

        return ['available', []];
    }

    /**
     * Booking yang menahan slot: pending (1) dan disetujui (2).
     */
    protected function bookingMap(Carbon $start, Carbon $end): array
    {
        $rows = OrderDetail::query()
            ->whereBetween('tgl_mulai', [$start->toDateString(), $end->toDateString()])
            ->whereIn('status_approval', [1, 2])
            ->get(['id_booking', 'id_lapangan', 'id_sesi', 'tgl_mulai', 'status_approval']);

        $map = [];

        foreach ($rows as $row) {
            $tgl = $row->tgl_mulai instanceof \DateTimeInterface
                ? $row->tgl_mulai->format('Y-m-d')
                : substr((string) $row->tgl_mulai, 0, 10);

            $map[$tgl.'|'.$row->id_lapangan.'|'.$row->id_sesi] = $row;
        }

        return $map;
    }

    protected function blokList(Carbon $start, Carbon $end): Collection
    {
        return LapanganBlok::query()
            ->aktif()
            ->rentang($start->toDateString(), $end->toDateString())
            ->get();
    }

    protected function matchBlok(Collection $blok, Lapangan $lap, string $dateStr, string $jamMulai, string $jamSelesai): ?LapanganBlok
    {
        foreach ($blok as $item) {
            if ($dateStr < $item->tgl_mulai->toDateString() || $dateStr > $item->tgl_selesai->toDateString()) {
                continue;
            }

            $cocokLapangan = $item->id_lapangan
                ? (int) $item->id_lapangan === (int) $lap->id
                : ($item->id_jenis_lapang
                    ? (int) $item->id_jenis_lapang === (int) $lap->id_jenis_lapang
                    : true);

            if (! $cocokLapangan) {
                continue;
            }

            if ($item->is_all_day || ! $item->jam_mulai || ! $item->jam_selesai) {
                return $item;
            }

            $blokMulai = substr((string) $item->jam_mulai, 0, 5);
            $blokSelesai = substr((string) $item->jam_selesai, 0, 5);

            // Slot dianggap terblokir bila jamnya beririsan.
            if ($jamMulai < $blokSelesai && $jamSelesai > $blokMulai) {
                return $item;
            }
        }

        return null;
    }

    /**
     * Ringkasan status untuk satu rentang (dipakai dashboard admin).
     */
    public function summary(array $data): array
    {
        $counts = array_fill_keys(array_keys(self::STATUS_LABEL), 0);
        $total = 0;

        foreach ($data['days'] as $day) {
            foreach ($day['slots'] as $slot) {
                $counts[$slot['status']] = ($counts[$slot['status']] ?? 0) + 1;
                $total++;
            }
        }

        return ['total' => $total, 'counts' => $counts];
    }
}
