<?php

namespace App\Services\Aqwa;

use App\Models\Aqwa\AqwaMembership;
use App\Models\Aqwa\AqwaOrder;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Data untuk "Rekap Penerimaan Member AQWA GYM".
 *
 * Satu baris = satu pesanan LUNAS dalam periode. Kolom mengikuti format
 * rekap resmi yang dipakai HCD:
 *
 *   No | Tanggal Daftar | Tanggal Gabung | Nama Lengkap |
 *   Ikhwan/Akhwat | Nomor HP | Paket Member | Nominal | Waktu Latihan
 *
 * - Tanggal Daftar = tanggal pesanan dibuat
 * - Tanggal Gabung = tanggal mulai membership (starts_at)
 * - Waktu Latihan  = preferensi jam latihan member
 */
class AqwaRecapService
{
    /**
     * Ambil baris rekap untuk rentang tanggal (berdasarkan tanggal lunas).
     *
     * Satu baris = satu pesanan lunas. Kalau pesanan berisi membership + PT,
     * nilainya dipecah: kolom Gym dan kolom PT terisi masing-masing.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function rows(Carbon $from, Carbon $to): Collection
    {
        $orders = AqwaOrder::with(['user', 'plan', 'ptPlan'])
            ->where('status', 'paid')
            ->whereBetween('paid_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->whereHas('user', fn ($q) => $q->where('is_demo', false))
            ->orderBy('paid_at')
            ->orderBy('id')
            ->get();

        // Tanggal gabung diambil dari membership yang lahir dari pesanan itu.
        $memberships = AqwaMembership::whereIn('order_id', $orders->pluck('id'))
            ->get()
            ->keyBy('order_id');

        return $orders->values()->map(function (AqwaOrder $order, int $i) use ($memberships) {
            $user = $order->user;
            $membership = $memberships[$order->id] ?? null;

            $ptAmount = (int) ($order->pt_amount ?? 0);
            $gymAmount = max(0, (int) $order->total - $ptAmount);

            // Order PT saja: tidak ada komponen gym.
            $isPtOnly = $order->is_pt_only;

            return [
                'no' => $i + 1,
                'order_id' => $order->id,
                'reference' => $order->reference,
                'registered_at' => $order->created_at,
                'joined_at' => $membership?->starts_at ?? $order->paid_at,
                'name' => $user?->name ?? '-',
                'gender' => $user?->gender,
                'gender_label' => match ($user?->gender) {
                    'ikhwan' => 'Ikhwan',
                    'akhwat' => 'Akhwat',
                    default => '-',
                },
                'phone' => $user?->phone ?? '-',
                'plan' => $isPtOnly ? '-' : ($order->plan?->name ?? '-'),
                'pt_plan' => $order->ptPlan?->name ?? '-',
                'gym_amount' => $isPtOnly ? 0 : $gymAmount,
                'pt_amount' => $ptAmount,
                'amount' => (int) $order->total,
                'training_time' => $this->trainingTime($user?->preferred_times),
                'paid_at' => $order->paid_at,
                'is_pt_only' => $isPtOnly,
                'has_pt' => $ptAmount > 0,
            ];
        });
    }

    /**
     * Ringkasan untuk kartu statistik.
     *
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return array{count: int, total: int, gym: int, pt: int, ikhwan: int, akhwat: int, pt_count: int}
     */
    public function summary(Collection $rows): array
    {
        return [
            'count' => $rows->count(),
            'total' => (int) $rows->sum('amount'),
            'gym' => (int) $rows->sum('gym_amount'),
            'pt' => (int) $rows->sum('pt_amount'),
            'pt_count' => $rows->where('has_pt', true)->count(),
            'ikhwan' => $rows->where('gender', 'ikhwan')->count(),
            'akhwat' => $rows->where('gender', 'akhwat')->count(),
        ];
    }

    /**
     * Baris khusus rekap Gym (tanpa order PT saja).
     *
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return Collection<int, array<string, mixed>>
     */
    public function gymRows(Collection $rows): Collection
    {
        return $rows->reject(fn ($r) => $r['is_pt_only'])->values();
    }

    /**
     * Baris khusus rekap PT (hanya yang punya komponen PT).
     *
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return Collection<int, array<string, mixed>>
     */
    public function ptRows(Collection $rows): Collection
    {
        return $rows->filter(fn ($r) => $r['has_pt'])->values();
    }

    /**
     * Preferensi waktu latihan jadi teks: "Pagi, Sore".
     */
    public function trainingTime(mixed $preferred): string
    {
        $labels = [
            'pagi' => 'Pagi',
            'siang' => 'Siang',
            'sore' => 'Sore',
            'malam' => 'Malam',
        ];

        $values = is_array($preferred) ? $preferred : (array) json_decode((string) $preferred, true);

        $out = [];

        foreach ($values as $value) {
            $key = strtolower(trim((string) $value));

            if (isset($labels[$key])) {
                $out[] = $labels[$key];
            }
        }

        return $out === [] ? '-' : implode(', ', array_unique($out));
    }

    /**
     * Label periode: "14 Desember 2026 - 16 Desember 2026".
     */
    public function periodLabel(Carbon $from, Carbon $to): string
    {
        return $from->copy()->locale('id')->translatedFormat('d F Y')
            .' - '.$to->copy()->locale('id')->translatedFormat('d F Y');
    }
}
