<?php

namespace App\Services\Aqwa;

use App\Models\Aqwa\AqwaMembership;
use App\Models\Aqwa\AqwaOrder;
use App\Models\Aqwa\AqwaPlan;
use App\Models\Aqwa\AqwaPtPackage;
use App\Models\Aqwa\AqwaPtSession;
use App\Models\Aqwa\AqwaPtTrainer;
use App\Models\Aqwa\AqwaUser;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Personal Trainer (PT) — sisi admin.
 *
 * Logika sama dengan App\Services\PtService di project aqwa, tapi
 * memakai model Aqwa\* supaya bisa dipakai dari admin console.
 */
class AqwaPtService
{
    public function now(): Carbon
    {
        return Carbon::now('Asia/Jakarta');
    }

    /* ==================================================================
     | PAKET PT
     | ================================================================== */

    /**
     * Buat paket PT dari order yang sudah lunas (idempoten).
     */
    public function createFromOrder(AqwaOrder $order, ?Carbon $paidAt = null): ?AqwaPtPackage
    {
        if (! $order->has_pt) {
            return null;
        }

        $existing = AqwaPtPackage::where('order_id', $order->id)->first();

        if ($existing) {
            return $existing;
        }

        $plan = AqwaPlan::find($order->pt_plan_id);

        if (! $plan || ! $plan->is_pt) {
            return null;
        }

        $start = ($paidAt ?? $this->now())->copy()->startOfDay();
        $validityMonths = max(1, (int) $plan->validity_months);
        $expires = $start->copy()->addMonthsNoOverflow($validityMonths);

        $package = AqwaPtPackage::create([
            'user_id' => $order->user_id,
            'order_id' => $order->id,
            'plan_id' => $plan->id,
            'trainer_id' => null,
            'package_name' => $plan->name,
            'total_sessions' => max(1, (int) $plan->session_count),
            'used_sessions' => 0,
            'session_duration_minutes' => max(1, (int) ($plan->session_duration_minutes ?: 60)),
            'starts_at' => $start->toDateString(),
            'expires_at' => $expires->toDateString(),
            'status' => AqwaPtPackage::STATUS_PENDING,
        ]);

        // Auto-assign kalau hanya ada satu PT untuk gender member.
        $user = AqwaUser::find($order->user_id);

        if ($user) {
            $trainers = $this->trainersFor($user->gender);

            if ($trainers->count() === 1) {
                $this->assignTrainer($package, $trainers->first(), 'Sistem (otomatis)');
            }
        }

        return $package->refresh();
    }

    /**
     * @return Collection<int, AqwaPtTrainer>
     */
    public function trainersFor(string $gender): Collection
    {
        return AqwaPtTrainer::query()->active()->gender($gender)->get();
    }

    public function defaultTrainerFor(string $gender): ?AqwaPtTrainer
    {
        $trainers = $this->trainersFor($gender);

        return $trainers->count() === 1 ? $trainers->first() : null;
    }

    public function assignTrainer(AqwaPtPackage $package, AqwaPtTrainer $trainer, ?string $by = null): AqwaPtPackage
    {
        $user = $package->user;

        if ($user && $trainer->gender !== $user->gender) {
            throw ValidationException::withMessages([
                'trainer_id' => 'Trainer '.$trainer->name.' ('.$trainer->gender_label.') tidak sesuai gender member ('
                    .($user->gender === 'ikhwan' ? 'Laki-laki' : 'Perempuan').').',
            ]);
        }

        $package->update([
            'trainer_id' => $trainer->id,
            'status' => $package->status === AqwaPtPackage::STATUS_PENDING
                ? AqwaPtPackage::STATUS_ACTIVE
                : $package->status,
            'assigned_at' => $this->now(),
            'assigned_by' => $by,
        ]);

        // Sinkronkan trainer di semua sesi yang belum selesai.
        AqwaPtSession::where('pt_package_id', $package->id)
            ->whereIn('status', [AqwaPtSession::STATUS_SCHEDULED, AqwaPtSession::STATUS_ONGOING])
            ->update(['trainer_id' => $trainer->id]);

        return $package->refresh();
    }

    /* ==================================================================
     | JADWAL SESI
     | ================================================================== */

    public function scheduleSession(
        AqwaPtPackage $package,
        Carbon $date,
        ?string $startTime = null,
        ?int $durationMinutes = null,
        ?string $note = null,
        ?string $by = null,
    ): AqwaPtSession {
        $user = $package->user;

        if (! $user) {
            throw ValidationException::withMessages(['session_date' => 'Member untuk paket ini tidak ditemukan.']);
        }

        if (! $package->trainer_id) {
            throw ValidationException::withMessages([
                'trainer_id' => 'Assign Personal Trainer dulu sebelum menjadwalkan sesi.',
            ]);
        }

        $date = $date->copy()->startOfDay();

        if ($date->lt($package->starts_at->copy()->startOfDay())) {
            throw ValidationException::withMessages([
                'session_date' => 'Tanggal sesi sebelum masa berlaku paket dimulai ('.$package->starts_at->translatedFormat('d F Y').').',
            ]);
        }

        if ($date->gt($package->expires_at->copy()->startOfDay())) {
            throw ValidationException::withMessages([
                'session_date' => 'Tanggal sesi melewati masa berlaku paket ('.$package->expires_at->translatedFormat('d F Y').').',
            ]);
        }

        if (! $user->canAttendOn($date)) {
            $label = $user->gender === 'ikhwan' ? 'ganjil (laki-laki)' : 'genap (perempuan)';

            throw ValidationException::withMessages([
                'session_date' => 'Tanggal '.$date->day.' tidak sesuai jadwal '.$label.'. Pilih tanggal lain.',
            ]);
        }

        // Gym tutup penuh.
        $closure = \App\Models\Aqwa\AqwaGymClosure::query()
            ->active()
            ->onDate($date)
            ->where('is_all_day', true)
            ->first();

        if ($closure) {
            throw ValidationException::withMessages([
                'session_date' => 'Gym tutup pada tanggal tersebut ('.$closure->title.'). Pilih tanggal lain.',
            ]);
        }

        $scheduled = $package->sessions()
            ->whereIn('status', [AqwaPtSession::STATUS_SCHEDULED, AqwaPtSession::STATUS_ONGOING, AqwaPtSession::STATUS_DONE])
            ->count();

        if ($scheduled >= $package->total_sessions) {
            throw ValidationException::withMessages([
                'session_date' => 'Semua '.$package->total_sessions.' sesi sudah terjadwal atau selesai.',
            ]);
        }

        $duration = max(15, (int) ($durationMinutes ?: $package->session_duration_minutes ?: 60));
        $start = $this->normalizeTime($startTime) ?? '07:00';
        $end = $this->addMinutes($start, $duration);

        $clash = AqwaPtSession::query()
            ->whereDate('session_date', $date->toDateString())
            ->whereIn('status', [AqwaPtSession::STATUS_SCHEDULED, AqwaPtSession::STATUS_ONGOING])
            ->where(function ($q) use ($package) {
                $q->where('user_id', $package->user_id)
                    ->orWhere('trainer_id', $package->trainer_id);
            })
            ->get()
            ->first(fn (AqwaPtSession $s) => $this->overlaps($s->start_time, $s->end_time, $start, $end));

        if ($clash) {
            throw ValidationException::withMessages([
                'start_time' => 'Jam bentrok dengan sesi lain ('.$clash->time_range_label.'). Pilih jam lain.',
            ]);
        }

        $nextNo = (int) $package->sessions()->max('session_no') + 1;

        return AqwaPtSession::create([
            'pt_package_id' => $package->id,
            'user_id' => $package->user_id,
            'trainer_id' => $package->trainer_id,
            'session_no' => $nextNo,
            'session_date' => $date->toDateString(),
            'start_time' => $start,
            'end_time' => $end,
            'duration_minutes' => $duration,
            'status' => AqwaPtSession::STATUS_SCHEDULED,
            'note' => $note,
            'created_by' => $by,
        ]);
    }

    /**
     * Ubah jadwal sesi (tanggal / jam / durasi).
     *
     * Aturan: jadwal hanya boleh diubah paling lambat 24 jam sebelum sesi
     * dimulai. Lewat dari itu sesi terkunci dan harus ditandai tidak hadir.
     */
    public function rescheduleSession(
        AqwaPtSession $session,
        Carbon $date,
        ?string $startTime = null,
        ?int $durationMinutes = null,
        ?string $note = null,
    ): AqwaPtSession {
        $package = $session->package;
        $user = $session->user;

        if (! $package || ! $user) {
            throw ValidationException::withMessages(['session_date' => 'Data sesi tidak lengkap.']);
        }

        if (in_array($session->status, [AqwaPtSession::STATUS_DONE, AqwaPtSession::STATUS_CANCELLED], true)) {
            throw ValidationException::withMessages([
                'session_date' => 'Sesi yang sudah selesai atau dibatalkan tidak bisa dijadwalkan ulang.',
            ]);
        }

        // Batas 24 jam sebelum sesi dimulai.
        $deadline = $this->rescheduleDeadline($session);

        if ($this->now()->gte($deadline)) {
            throw ValidationException::withMessages([
                'session_date' => 'Jadwal sesi ini sudah terkunci. Perubahan hanya bisa dilakukan '
                    .'paling lambat 24 jam sebelum sesi dimulai (batas: '
                    .$deadline->translatedFormat('d M Y, H:i').' WIB). '
                    .'Kalau member tidak hadir, tandai sesi sebagai tidak hadir.',
            ]);
        }

        $date = $date->copy()->startOfDay();

        if ($date->lt($package->starts_at->copy()->startOfDay()) || $date->gt($package->expires_at->copy()->startOfDay())) {
            throw ValidationException::withMessages([
                'session_date' => 'Tanggal harus di dalam masa berlaku paket ('
                    .$package->starts_at->translatedFormat('d M Y').' – '
                    .$package->expires_at->translatedFormat('d M Y').').',
            ]);
        }

        if (! $user->canAttendOn($date)) {
            $label = $user->gender === 'ikhwan' ? 'ganjil (laki-laki)' : 'genap (perempuan)';

            throw ValidationException::withMessages([
                'session_date' => 'Tanggal '.$date->day.' tidak sesuai jadwal '.$label.'.',
            ]);
        }

        $closure = \App\Models\Aqwa\AqwaGymClosure::query()
            ->active()
            ->onDate($date)
            ->where('is_all_day', true)
            ->first();

        if ($closure) {
            throw ValidationException::withMessages([
                'session_date' => 'Gym tutup pada tanggal tersebut ('.$closure->title.').',
            ]);
        }

        $duration = max(15, (int) ($durationMinutes ?: $session->duration_minutes ?: 60));
        $start = $this->normalizeTime($startTime) ?? $session->start_time ?? '07:00';
        $end = $this->addMinutes($start, $duration);

        $clash = AqwaPtSession::query()
            ->whereDate('session_date', $date->toDateString())
            ->whereIn('status', [AqwaPtSession::STATUS_SCHEDULED, AqwaPtSession::STATUS_ONGOING])
            ->where('id', '!=', $session->id)
            ->where(function ($q) use ($session) {
                $q->where('user_id', $session->user_id)
                    ->orWhere('trainer_id', $session->trainer_id);
            })
            ->get()
            ->first(fn (AqwaPtSession $s) => $this->overlaps($s->start_time, $s->end_time, $start, $end));

        if ($clash) {
            throw ValidationException::withMessages([
                'start_time' => 'Jam bentrok dengan sesi lain ('.$clash->time_range_label.').',
            ]);
        }

        $session->update([
            'session_date' => $date->toDateString(),
            'start_time' => $start,
            'end_time' => $end,
            'duration_minutes' => $duration,
            'note' => $note ?? $session->note,
        ]);

        return $session->refresh();
    }

    public function cancelSession(AqwaPtSession $session, ?string $reason = null): AqwaPtSession
    {
        if ($session->status === AqwaPtSession::STATUS_DONE) {
            throw ValidationException::withMessages([
                'session' => 'Sesi yang sudah selesai tidak bisa dibatalkan.',
            ]);
        }

        $session->update([
            'status' => AqwaPtSession::STATUS_CANCELLED,
            'note' => $reason ?? $session->note,
        ]);

        return $session->refresh();
    }

    /* ==================================================================
     | PRESENSI
     | ================================================================== */

    public function checkIn(AqwaPtSession $session, ?string $by = null): array
    {
        $now = $this->now();

        if ($session->status === AqwaPtSession::STATUS_ONGOING) {
            return ['ok' => false, 'message' => 'Sesi ini sudah check-in pukul '.$session->checked_in_at?->format('H:i').'.'];
        }

        if ($session->status !== AqwaPtSession::STATUS_SCHEDULED) {
            return ['ok' => false, 'message' => 'Sesi berstatus "'.$session->status_label.'" tidak bisa check-in.'];
        }

        if (! $session->session_date->isSameDay($now)) {
            return ['ok' => false, 'message' => 'Sesi ini dijadwalkan '.$session->session_date->translatedFormat('d F Y').', bukan hari ini.'];
        }

        $session->update([
            'status' => AqwaPtSession::STATUS_ONGOING,
            'checked_in_at' => $now,
            'checked_in_by' => $by,
        ]);

        return ['ok' => true, 'message' => 'Check-in sesi PT berhasil pukul '.$now->format('H:i').'.', 'session' => $session->refresh()];
    }

    public function checkOut(AqwaPtSession $session, ?string $by = null, ?string $trainerNote = null): array
    {
        if ($session->status !== AqwaPtSession::STATUS_ONGOING) {
            return ['ok' => false, 'message' => 'Sesi ini belum check-in.'];
        }

        $now = $this->now();

        DB::transaction(function () use ($session, $now, $by, $trainerNote) {
            $session->update([
                'status' => AqwaPtSession::STATUS_DONE,
                'checked_out_at' => $now,
                'checked_out_by' => $by,
                'trainer_note' => $trainerNote ?? $session->trainer_note,
            ]);

            $package = $session->package;

            if ($package) {
                $used = $package->sessions()->where('status', AqwaPtSession::STATUS_DONE)->count();

                $package->update([
                    'used_sessions' => $used,
                    'status' => $used >= $package->total_sessions
                        ? AqwaPtPackage::STATUS_COMPLETED
                        : $package->status,
                ]);
            }
        });

        return ['ok' => true, 'message' => 'Check-out sesi PT berhasil. Sesi dihitung selesai.', 'session' => $session->refresh()];
    }

    public function markMissed(AqwaPtSession $session, ?string $by = null): array
    {
        if ($session->status === AqwaPtSession::STATUS_DONE) {
            return ['ok' => false, 'message' => 'Sesi ini sudah selesai.'];
        }

        DB::transaction(function () use ($session, $by) {
            $session->update([
                'status' => AqwaPtSession::STATUS_MISSED,
                'checked_out_by' => $by,
            ]);

            $package = $session->package;

            if ($package) {
                $used = $package->sessions()
                    ->whereIn('status', [AqwaPtSession::STATUS_DONE, AqwaPtSession::STATUS_MISSED])
                    ->count();

                $package->update([
                    'used_sessions' => $used,
                    'status' => $used >= $package->total_sessions
                        ? AqwaPtPackage::STATUS_COMPLETED
                        : $package->status,
                ]);
            }
        });

        return ['ok' => true, 'message' => 'Sesi ditandai tidak hadir. Kuota tetap terpakai.', 'session' => $session->refresh()];
    }

    /* ==================================================================
     | HELPER
     | ================================================================== */

    /**
     * Batas waktu perubahan jadwal: 24 jam sebelum sesi dimulai.
     */
    public function rescheduleDeadline(AqwaPtSession $session): Carbon
    {
        $start = $session->session_date->copy()->startOfDay();

        if ($session->start_time) {
            $normalized = $this->normalizeTime($session->start_time);

            if ($normalized) {
                $start->setTimeFromTimeString($normalized.':00');
            }
        }

        return $start->subHours(24);
    }

    /**
     * Apakah jadwal sesi ini masih boleh diubah.
     */
    public function canReschedule(AqwaPtSession $session): bool
    {
        if (in_array($session->status, [AqwaPtSession::STATUS_DONE, AqwaPtSession::STATUS_CANCELLED], true)) {
            return false;
        }

        return $this->now()->lt($this->rescheduleDeadline($session));
    }

    public function normalizeTime(?string $time): ?string
    {
        $time = trim((string) $time);

        if ($time === '') {
            return null;
        }

        if (! preg_match('/^(\d{1,2})(?::(\d{1,2}))?/', $time, $m)) {
            return null;
        }

        $hour = (int) $m[1];
        $minute = isset($m[2]) ? (int) $m[2] : 0;

        if ($hour > 23 || $minute > 59) {
            return null;
        }

        return sprintf('%02d:%02d', $hour, $minute);
    }

    public function addMinutes(string $time, int $minutes): string
    {
        $normalized = $this->normalizeTime($time) ?? '07:00';
        [$h, $m] = array_map('intval', explode(':', $normalized));

        $total = min(23 * 60 + 59, $h * 60 + $m + max(0, $minutes));

        return sprintf('%02d:%02d', intdiv($total, 60), $total % 60);
    }

    protected function overlaps(?string $aStart, ?string $aEnd, ?string $bStart, ?string $bEnd): bool
    {
        $a1 = $this->minutesOf($aStart);
        $a2 = $this->minutesOf($aEnd);
        $b1 = $this->minutesOf($bStart);
        $b2 = $this->minutesOf($bEnd);

        if ($a1 === null || $a2 === null || $b1 === null || $b2 === null) {
            return false;
        }

        return $a1 < $b2 && $b1 < $a2;
    }

    protected function minutesOf(?string $time): ?int
    {
        $normalized = $this->normalizeTime($time);

        if ($normalized === null) {
            return null;
        }

        [$h, $m] = array_map('intval', explode(':', $normalized));

        return $h * 60 + $m;
    }

    public function activeMembership(AqwaUser $user): ?AqwaMembership
    {
        $today = $this->now()->toDateString();

        return AqwaMembership::query()
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->whereDate('starts_at', '<=', $today)
            ->whereDate('ends_at', '>=', $today)
            ->orderByDesc('ends_at')
            ->first();
    }
}
