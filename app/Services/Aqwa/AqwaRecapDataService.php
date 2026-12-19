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
            ->whereHas('user', fn ($q) => $q->where('is_demo', false))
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
        $users = AqwaUser::where('is_demo', false)->orderBy('name')->get();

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
            ->whereHas('user', fn ($q) => $q->where('is_demo', false))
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
     | VOUCHER
     | ================================================================== */

    /**
     * Rekap pemakaian voucher dalam periode (berdasarkan pesanan lunas).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function voucherRows(Carbon $from, Carbon $to): Collection
    {
        $orders = AqwaOrder::with('user')
            ->whereNotNull('voucher_id')
            ->where('status', 'paid')
            ->whereBetween('paid_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->whereHas('user', fn ($q) => $q->where('is_demo', false))
            ->orderBy('paid_at')
            ->get();

        return $orders->groupBy('voucher_id')->values()->map(function (Collection $group, int $i) {
            $first = $group->first();
            $voucher = \App\Models\Aqwa\AqwaVoucher::find($first->voucher_id);

            return [
                'no' => $i + 1,
                'code' => $first->voucher_code ?? $voucher?->code ?? '-',
                'name' => $voucher?->name ?? '-',
                'type_label' => $voucher
                    ? ($voucher->type === 'percent'
                        ? $voucher->value.'%'.($voucher->max_discount ? ' (maks Rp'.number_format($voucher->max_discount, 0, ',', '.').')' : '')
                        : 'Rp'.number_format($voucher->value, 0, ',', '.'))
                    : '-',
                'source' => $voucher?->source ?? '-',
                'used' => $group->count(),
                'discount' => (int) $group->sum('discount'),
                'revenue' => (int) $group->sum('total'),
                'members' => $group->pluck('user.name')->filter()->unique()->implode(', '),
            ];
        })->sortByDesc('used')->values();
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return array{codes: int, used: int, discount: int, revenue: int}
     */
    public function voucherSummary(Collection $rows): array
    {
        return [
            'codes' => $rows->count(),
            'used' => (int) $rows->sum('used'),
            'discount' => (int) $rows->sum('discount'),
            'revenue' => (int) $rows->sum('revenue'),
        ];
    }

    /* ==================================================================
     | REFERRAL
     | ================================================================== */

    /**
     * Rekap referral dalam periode.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function referralRows(Carbon $from, Carbon $to): Collection
    {
        $rows = \App\Models\Aqwa\AqwaReferral::with(['referrer', 'referee', 'voucher'])
            ->whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->orderBy('created_at')
            ->get();

        return $rows->values()->map(function ($r, int $i) {
            return [
                'no' => $i + 1,
                'date' => $r->created_at,
                'referrer' => $r->referrer?->name ?? '-',
                'referrer_code' => $r->referrer?->member_code ?? '-',
                'referee' => $r->referee?->name ?? '-',
                'referee_code' => $r->referee?->member_code ?? '-',
                'code_used' => $r->code_used ?? '-',
                'status' => match ($r->status) {
                    'rewarded' => 'Diberi hadiah',
                    'skipped' => 'Dilewati',
                    default => 'Menunggu',
                },
                'voucher_code' => $r->voucher?->code ?? '-',
                'rewarded_at' => $r->rewarded_at,
            ];
        });
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return array{total: int, rewarded: int, pending: int, skipped: int}
     */
    public function referralSummary(Collection $rows): array
    {
        return [
            'total' => $rows->count(),
            'rewarded' => $rows->where('status', 'Diberi hadiah')->count(),
            'pending' => $rows->where('status', 'Menunggu')->count(),
            'skipped' => $rows->where('status', 'Dilewati')->count(),
        ];
    }

    /* ==================================================================
     | PENDAPATAN PER METODE
     | ================================================================== */

    /**
     * Rekap pendapatan per metode pembayaran.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function revenueRows(Carbon $from, Carbon $to): Collection
    {
        $orders = AqwaOrder::with('plan')
            ->where('status', 'paid')
            ->whereBetween('paid_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->whereHas('user', fn ($q) => $q->where('is_demo', false))
            ->get();

        return $orders->groupBy(fn ($o) => $o->payment_method_label)->map(function (Collection $group, string $label) {
            // Ganti em dash dengan tanda hubung biasa supaya aman di Excel
            // (beberapa pembaca Excel menampilkan karakter rusak).
            $label = str_replace(["\u{2014}", "\u{2013}"], '-', $label);

            return [
                'method' => $label,
                'orders' => $group->count(),
                'gross' => (int) $group->sum('base_amount'),
                'discount' => (int) $group->sum('discount'),
                'net' => (int) $group->sum('total'),
                'plans' => $group->pluck('plan.name')->filter()->unique()->implode(', '),
            ];
        })->sortByDesc('net')->values();
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return array{orders: int, gross: int, discount: int, net: int}
     */
    public function revenueSummary(Collection $rows): array
    {
        return [
            'orders' => (int) $rows->sum('orders'),
            'gross' => (int) $rows->sum('gross'),
            'discount' => (int) $rows->sum('discount'),
            'net' => (int) $rows->sum('net'),
        ];
    }

    /* ==================================================================
     | MEMBER AKAN KADALUWARSA
     | ================================================================== */

    /**
     * Member yang masa aktifnya berakhir dalam rentang tanggal.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function expiringRows(Carbon $from, Carbon $to): Collection
    {
        $rows = AqwaMembership::with(['user', 'plan'])
            ->where('status', '!=', 'cancelled')
            ->whereBetween('ends_at', [$from->toDateString(), $to->toDateString()])
            ->whereHas('user', fn ($q) => $q->where('is_demo', false))
            ->orderBy('ends_at')
            ->get();

        return $rows->values()->map(function (AqwaMembership $m, int $i) {
            $daysLeft = (int) Carbon::now('Asia/Jakarta')->startOfDay()
                ->diffInDays($m->ends_at->copy()->startOfDay(), false);

            return [
                'no' => $i + 1,
                'name' => $m->user?->name ?? '-',
                'member_code' => $m->member_code,
                'gender_label' => match ($m->user?->gender) {
                    'ikhwan' => 'Ikhwan',
                    'akhwat' => 'Akhwat',
                    default => '-',
                },
                'phone' => $m->user?->phone ?? '-',
                'plan' => $m->plan?->name ?? '-',
                'starts_at' => $m->starts_at,
                'ends_at' => $m->ends_at,
                'days_left' => $daysLeft,
                'status' => $m->status_label,
            ];
        });
    }

    /**
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return array{total: int, this_week: int, already_expired: int}
     */
    public function expiringSummary(Collection $rows): array
    {
        return [
            'total' => $rows->count(),
            'this_week' => $rows->filter(fn ($r) => $r['days_left'] >= 0 && $r['days_left'] <= 7)->count(),
            'already_expired' => $rows->filter(fn ($r) => $r['days_left'] < 0)->count(),
        ];
    }

    /* ==================================================================
     | PRESENSI SESI PERSONAL TRAINER
     | ================================================================== */

    /**
     * Rekap presensi sesi PT dalam rentang tanggal.
     *
     * Satu baris = satu sesi PT. Sesi yang belum check-in tetap muncul
     * supaya admin bisa melihat sesi yang terlewat.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function ptAttendanceRows(Carbon $from, Carbon $to): Collection
    {
        $sessions = \App\Models\Aqwa\AqwaPtSession::with(['user', 'trainer', 'package'])
            ->whereBetween('session_date', [$from->toDateString(), $to->toDateString()])
            ->whereHas('user', fn ($q) => $q->where('is_demo', false))
            ->orderBy('session_date')
            ->orderBy('start_time')
            ->get();

        return $sessions->values()->map(function ($s, int $i) {
            $minutes = null;

            if ($s->checked_in_at && $s->checked_out_at) {
                $minutes = (int) $s->checked_in_at->diffInMinutes($s->checked_out_at);
            }

            return [
                'no' => $i + 1,
                'session_id' => $s->id,
                'date' => $s->session_date,
                'session_no' => $s->session_no,
                'name' => $s->user?->name ?? '-',
                'member_code' => $s->user?->member_code ?? '-',
                'gender_label' => match ($s->user?->gender) {
                    'ikhwan' => 'Ikhwan',
                    'akhwat' => 'Akhwat',
                    default => '-',
                },
                'phone' => $s->user?->phone ?? '-',
                'trainer' => $s->trainer?->name ?? '-',
                'package' => $s->package?->package_name ?? '-',
                'time_range' => $s->time_range_label,
                'checked_in' => $s->checked_in_at?->format('H:i') ?? '-',
                'checked_out' => $s->checked_out_at?->format('H:i') ?? '-',
                'duration_minutes' => $minutes,
                'duration_label' => $minutes === null ? '-' : $this->durationLabel($minutes),
                'sessions_used' => (int) ($s->sessions_used ?? 1),
                'status' => $s->status,
                'status_label' => $s->status_label,
            ];
        });
    }

    /**
     * Ringkasan presensi sesi PT.
     *
     * @param  Collection<int, array<string, mixed>>  $rows
     * @return array{total: int, done: int, ongoing: int, scheduled: int, missed: int, cancelled: int, members: int, trainers: int, avg_minutes: int}
     */
    public function ptAttendanceSummary(Collection $rows): array
    {
        $durations = $rows->pluck('duration_minutes')->filter(fn ($m) => $m !== null);

        return [
            'total' => $rows->count(),
            'sessions_used' => (int) $rows->sum('sessions_used'),
            'done' => $rows->where('status', 'done')->count(),
            'ongoing' => $rows->where('status', 'ongoing')->count(),
            'scheduled' => $rows->where('status', 'scheduled')->count(),
            'missed' => $rows->where('status', 'missed')->count(),
            'cancelled' => $rows->where('status', 'cancelled')->count(),
            'members' => $rows->pluck('name')->unique()->count(),
            'trainers' => $rows->pluck('trainer')->reject(fn ($t) => $t === '-')->unique()->count(),
            'avg_minutes' => $durations->isEmpty() ? 0 : (int) round($durations->avg()),
        ];
    }

    /**
     * Rekap sesi PT per member (bukan per baris sesi).
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function ptAttendanceByMember(Carbon $from, Carbon $to): Collection
    {
        $rows = $this->ptAttendanceRows($from, $to);

        return $rows->groupBy('name')->map(function (Collection $group, string $name) {
            $durations = $group->pluck('duration_minutes')->filter(fn ($m) => $m !== null);

            return [
                'name' => $name,
                'member_code' => $group->first()['member_code'],
                'gender_label' => $group->first()['gender_label'],
                'phone' => $group->first()['phone'],
                'trainer' => $group->pluck('trainer')->reject(fn ($t) => $t === '-')->unique()->implode(', ') ?: '-',
                'package' => $group->pluck('package')->unique()->implode(', '),
                'sessions' => $group->count(),
                'sessions_used' => (int) $group->sum('sessions_used'),
                'done' => $group->where('status', 'done')->count(),
                'missed' => $group->where('status', 'missed')->count(),
                'first_session' => $group->min('date'),
                'last_session' => $group->max('date'),
                'total_minutes' => (int) $durations->sum(),
                'total_label' => $this->durationLabel((int) $durations->sum()),
            ];
        })->sortByDesc('sessions')->values();
    }

    /**
     * Rekap sesi PT per trainer.
     *
     * @return Collection<int, array<string, mixed>>
     */
    public function ptAttendanceByTrainer(Carbon $from, Carbon $to): Collection
    {
        $rows = $this->ptAttendanceRows($from, $to);

        return $rows->groupBy('trainer')->map(function (Collection $group, string $trainer) {
            $durations = $group->pluck('duration_minutes')->filter(fn ($m) => $m !== null);

            return [
                'trainer' => $trainer,
                'sessions' => $group->count(),
                'sessions_used' => (int) $group->sum('sessions_used'),
                'done' => $group->where('status', 'done')->count(),
                'missed' => $group->where('status', 'missed')->count(),
                'members' => $group->pluck('name')->unique()->count(),
                'total_minutes' => (int) $durations->sum(),
                'total_label' => $this->durationLabel((int) $durations->sum()),
            ];
        })->sortByDesc('sessions')->values();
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
