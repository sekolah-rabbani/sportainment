<?php

namespace App\Services\Aqwa;

use App\Models\Aqwa\AqwaAttendance;
use App\Models\Aqwa\AqwaMembership;
use App\Models\Aqwa\AqwaOrder;
use App\Models\Aqwa\AqwaUser;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Data untuk rekap-rekap AQWA selain penerimaan:
 *
 *  - presensi  : kehadiran per member dalam periode
 *  - member    : daftar member + status membership + total kunjungan/belanja
 *  - kpk       : tagihan KPK per NIK per periode (setoran HCD)
 */
class AqwaRecapDataService
{
    /* ==================================================================
     | PRESENSI
     | ================================================================== */

    /**
     * Rekap presensi per member dalam rentang tanggal.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function attendanceRows(Carbon $from, Carbon $to): Collection
    {
        $rows = AqwaAttendance::with('user')
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->orderBy('date')
            ->orderBy('checked_in_at')
            ->get();

        return $rows->values()->map(function (AqwaAttendance $a, int $i) {
            $minutes = null;

            if ($a->checked_in_at && $a->checked_out_at) {
                $minutes = (int) $a->checked_in_at->diffInMinutes($a->checked_out_at);
            }

            return [
                'no' => $i + 1,
                'date' => $a->date,
                'name' => $a->user?->name ?? '-',
                'member_code' => $a->user?->member_code ?? '-',
                'gender_label' => match ($a->user?->gender) {
                    'ikhwan' => 'Ikhwan',
                    'akhwat' => 'Akhwat',
                    default => '-',
                },
                'phone' => $a->user?->phone ?? '-',
                'checked_in' => $a->checked_in_at?->format('H:i') ?? '-',
                'checked_out' => $a->checked_out_at?->format('H:i') ?? '-',
                'duration_minutes' => $minutes,
                'duration_label' => $minutes === null ? '-' : $this->durationLabel($minutes),
                'source' => $a->source === 'admin' ? 'Admin' : 'Member',
            ];
        });
    }

    /**
     * Ringkasan presensi.
     *
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return array{visits: int, members: int, completed: int, avg_minutes: int}
     */
    public function attendanceSummary(Collection $rows): array
    {
        $durations = $rows->pluck('duration_minutes')->filter(fn ($m) => $m !== null);

        return [
            'visits' => $rows->count(),
            'members' => $rows->pluck('name')->unique()->count(),
            'completed' => $durations->count(),
            'avg_minutes' => $durations->isEmpty() ? 0 : (int) round($durations->avg()),
        ];
    }

    /**
     * Rekap kunjungan per member (bukan per baris presensi).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function attendanceByMember(Carbon $from, Carbon $to): Collection
    {
        $rows = $this->attendanceRows($from, $to);

        return $rows->groupBy('name')->map(function (Collection $group, string $name) {
            $durations = $group->pluck('duration_minutes')->filter(fn ($m) => $m !== null);

            return [
                'name' => $name,
                'member_code' => $group->first()['member_code'],
                'gender_label' => $group->first()['gender_label'],
                'phone' => $group->first()['phone'],
                'visits' => $group->count(),
                'first_visit' => $group->min('date'),
                'last_visit' => $group->max('date'),
                'total_minutes' => (int) $durations->sum(),
                'total_label' => $this->durationLabel((int) $durations->sum()),
            ];
        })->sortByDesc('visits')->values();
    }

    /* ==================================================================
     | MEMBER
     | ================================================================== */

    /**
     * Rekap member: status membership, kunjungan, dan belanja.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function memberRows(): Collection
    {
        $users = AqwaUser::orderBy('name')->get();

        $memberships = AqwaMembership::whereIn('user_id', $users->pluck('id'))
            ->where('status', '!=', 'cancelled')
            ->orderByDesc('ends_at')
            ->get()
            ->groupBy('user_id')
            ->map(fn ($rows) => $rows->first());

        $visits = AqwaAttendance::whereIn('user_id', $users->pluck('id'))
            ->selectRaw('user_id, COUNT(*) as total')
            ->groupBy('user_id')
            ->pluck('total', 'user_id');

        $spend = AqwaOrder::whereIn('user_id', $users->pluck('id'))
            ->where('status', 'paid')
            ->selectRaw('user_id, SUM(total) as total')
            ->groupBy('user_id')
            ->pluck('total', 'user_id');

        return $users->values()->map(function (AqwaUser $user, int $i) use ($memberships, $visits, $spend) {
            $ms = $memberships[$user->id] ?? null;

            return [
                'no' => $i + 1,
                'name' => $user->name,
                'member_code' => $user->member_code ?? '-',
                'gender_label' => match ($user->gender) {
                    'ikhwan' => 'Ikhwan',
                    'akhwat' => 'Akhwat',
                    default => '-',
                },
                'phone' => $user->phone ?? '-',
                'email' => $user->email,
                'joined_at' => $user->created_at,
                'plan' => $ms?->plan?->name ?? '-',
                'membership_status' => $ms?->status_label ?? 'Belum ada',
                'membership_ends' => $ms?->ends_at,
                'visits' => (int) ($visits[$user->id] ?? 0),
                'total_spend' => (int) ($spend[$user->id] ?? 0),
            ];
        });
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return array{total: int, active: int, ikhwan: int, akhwat: int, spend: int}
     */
    public function memberSummary(Collection $rows): array
    {
        return [
            'total' => $rows->count(),
            'active' => $rows->where('membership_status', 'Aktif')->count(),
            'ikhwan' => $rows->where('gender_label', 'Ikhwan')->count(),
            'akhwat' => $rows->where('gender_label', 'Akhwat')->count(),
            'spend' => (int) $rows->sum('total_spend'),
        ];
    }

    /* ==================================================================
     | KPK
     | ================================================================== */

    /**
     * Rekap tagihan KPK per NIK untuk periode tertentu (YYYY-MM).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function kpkRows(string $period): Collection
    {
        $orders = AqwaOrder::with(['user', 'plan'])
            ->whereNotNull('employee_nik')
            ->where('kpk_period', $period)
            ->orderBy('employee_nik')
            ->orderBy('id')
            ->get();

        return $orders->groupBy('employee_nik')->values()->map(function (Collection $group, int $i) use ($period) {
            $first = $group->first();

            return [
                'no' => $i + 1,
                'nik' => $first->employee_nik,
                'employee_name' => $first->employee_name ?? '-',
                'accounts' => $group->pluck('user.name')->filter()->unique()->implode(', '),
                'orders' => $group->count(),
                'total' => (int) $group->sum('total'),
                'paid' => (int) $group->where('status', 'paid')->sum('total'),
                'unpaid' => (int) $group->where('status', '!=', 'paid')->sum('total'),
                'period' => $period,
            ];
        });
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return array{nik: int, orders: int, total: int, paid: int, unpaid: int}
     */
    public function kpkSummary(Collection $rows): array
    {
        return [
            'nik' => $rows->count(),
            'orders' => (int) $rows->sum('orders'),
            'total' => (int) $rows->sum('total'),
            'paid' => (int) $rows->sum('paid'),
            'unpaid' => (int) $rows->sum('unpaid'),
        ];
    }

    /* ==================================================================
     | BANTUAN
     | ================================================================== */

    /**
     * Menit jadi "1j 25m".
     */
    public function durationLabel(int $minutes): string
    {
        if ($minutes <= 0) {
            return '-';
        }

        $hours = intdiv($minutes, 60);
        $rest = $minutes % 60;

        if ($hours === 0) {
            return $rest.'m';
        }

        return $hours.'j'.($rest > 0 ? ' '.$rest.'m' : '');
    }

    /**
     * Label periode Indonesia.
     */
    public function periodLabel(Carbon $from, Carbon $to): string
    {
        return $from->copy()->locale('id')->translatedFormat('d F Y')
            .' - '.$to->copy()->locale('id')->translatedFormat('d F Y');
    }
}
