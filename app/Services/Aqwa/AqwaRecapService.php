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
     * @return Collection<int, array<string, mixed>>
     */
    public function rows(Carbon $from, Carbon $to): Collection
    {
        $orders = AqwaOrder::with(['user', 'plan'])
            ->where('status', 'paid')
            ->whereBetween('paid_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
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
                'plan' => $order->plan?->name ?? '-',
                'amount' => (int) $order->total,
                'training_time' => $this->trainingTime($user?->preferred_times),
                'paid_at' => $order->paid_at,
            ];
        });
    }

    /**
     * Ringkasan untuk kartu statistik.
     *
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return array{count: int, total: int, ikhwan: int, akhwat: int}
     */
    public function summary(Collection $rows): array
    {
        return [
            'count' => $rows->count(),
            'total' => (int) $rows->sum('amount'),
            'ikhwan' => $rows->where('gender', 'ikhwan')->count(),
            'akhwat' => $rows->where('gender', 'akhwat')->count(),
        ];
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
