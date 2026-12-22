<?php

namespace App\Services\Aqwa;

use App\Models\Aqwa\AqwaMembership;
use App\Models\Aqwa\AqwaOrder;
use App\Models\Aqwa\AqwaPlan;
use App\Models\Aqwa\AqwaPtPackage;
use App\Models\Aqwa\AqwaPtSession;
use App\Models\Aqwa\AqwaPtSessionParticipant;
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

        // Jam sesi harus di dalam jam operasional gym.
        $hours = app(AqwaOperatingHoursService::class);
        $range = $hours->validateRange($date, $start, $end);

        if (! $range['ok']) {
            throw ValidationException::withMessages(['start_time' => $range['message']]);
        }

        // Bentrok dengan sesi lain di hari yang sama.
        //
        // Sesi berbarengan (grup) sengaja TIDAK dianggap bentrok: beberapa
        // member boleh berbagi satu coach di jam yang sama. Yang dicegah
        // hanya member yang sudah punya sesi lain di jam itu.
        $clash = AqwaPtSession::query()
            ->whereDate('session_date', $date->toDateString())
            ->whereIn('status', [AqwaPtSession::STATUS_SCHEDULED, AqwaPtSession::STATUS_ONGOING])
            ->where(function ($q) use ($package) {
                $q->where('user_id', $package->user_id)
                    ->orWhereHas('participants', fn ($p) => $p->where('user_id', $package->user_id));
            })
            ->get()
            ->first(fn (AqwaPtSession $s) => $this->overlaps($s->start_time, $s->end_time, $start, $end));

        if ($clash) {
            throw ValidationException::withMessages([
                'start_time' => 'Jam bentrok dengan sesi lain ('.$clash->time_range_label.'). Pilih jam lain.',
            ]);
        }

        $nextNo = (int) $package->sessions()->max('session_no') + 1;

        $session = AqwaPtSession::create([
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

        // Pemilik sesi selalu tercatat sebagai peserta, supaya daftar peserta
        // lengkap dan kuotanya ikut terhitung saat sesi grup.
        $this->ensureOwnerParticipant($session);

        return $session;
    }

    /**
     * Ubah jadwal sesi (tanggal / jam / durasi).
     *
     * Tidak ada batas waktu: admin yang memutuskan apakah sesi masih bisa
     * dipindah, dianggap telat datang, atau dihanguskan.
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

        // Jam sesi harus di dalam jam operasional gym.
        $hours = app(AqwaOperatingHoursService::class);
        $range = $hours->validateRange($date, $start, $end);

        if (! $range['ok']) {
            throw ValidationException::withMessages(['start_time' => $range['message']]);
        }

        $clash = AqwaPtSession::query()
            ->whereDate('session_date', $date->toDateString())
            ->whereIn('status', [AqwaPtSession::STATUS_SCHEDULED, AqwaPtSession::STATUS_ONGOING])
            ->where('id', '!=', $session->id)
            ->where(function ($q) use ($session) {
                $q->where('user_id', $session->user_id)
                    ->orWhereHas('participants', fn ($p) => $p->where('user_id', $session->user_id));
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
                'session' => 'Sesi yang sudah selesai tidak bisa dibatalkan. Gunakan "Batalkan hasil" untuk mengoreksi.',
            ]);
        }

        $session->update([
            'status' => AqwaPtSession::STATUS_CANCELLED,
            'note' => $reason ?? $session->note,
        ]);

        return $session->refresh();
    }

    /**
     * Koreksi status sesi yang sudah selesai / tidak hadir.
     *
     * Dipakai kalau admin salah menekan tombol: sesi yang sudah ditandai
     * selesai atau tidak hadir bisa dikembalikan ke terjadwal, dan kuota
     * paket dihitung ulang.
     */
    public function reopenSession(AqwaPtSession $session, ?string $reason = null): array
    {
        if (! in_array($session->status, [AqwaPtSession::STATUS_DONE, AqwaPtSession::STATUS_MISSED], true)) {
            return ['ok' => false, 'message' => 'Hanya sesi selesai atau tidak hadir yang bisa dikoreksi.'];
        }

        $package = $session->package;

        if (! $package) {
            return ['ok' => false, 'message' => 'Paket PT untuk sesi ini tidak ditemukan.'];
        }

        DB::transaction(function () use ($session, $package, $reason) {
            $session->update([
                'status' => AqwaPtSession::STATUS_SCHEDULED,
                'checked_in_at' => null,
                'checked_out_at' => null,
                'checked_in_by' => null,
                'checked_out_by' => null,
                'sessions_used' => 1,
                'note' => $reason ?? $session->note,
            ]);

            // Peserta sesi grup juga dikembalikan ke terjadwal.
            $session->participants()->update([
                'status' => AqwaPtSessionParticipant::STATUS_SCHEDULED,
                'checked_in_at' => null,
                'checked_out_at' => null,
                'checked_in_by' => null,
                'checked_out_by' => null,
                'sessions_used' => 1,
            ]);

            $this->recalculatePackage($package);

            $session->participants()
                ->where('pt_package_id', '!=', $package->id)
                ->with('package')
                ->get()
                ->each(fn (AqwaPtSessionParticipant $p) => $p->package
                    ? $this->recalculatePackage($p->package)
                    : null);
        });

        return [
            'ok' => true,
            'message' => 'Sesi dikembalikan ke status terjadwal. Kuota paket sudah dihitung ulang.',
            'session' => $session->refresh(),
        ];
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

        // Peserta yang belum check-in ikut tercatat berlangsung.
        $this->ensureOwnerParticipant($session);

        $session->participants()
            ->where('status', AqwaPtSessionParticipant::STATUS_SCHEDULED)
            ->update([
                'status' => AqwaPtSessionParticipant::STATUS_ONGOING,
                'checked_in_at' => $now,
                'checked_in_by' => $by,
            ]);

        return ['ok' => true, 'message' => 'Check-in sesi PT berhasil pukul '.$now->format('H:i').'.', 'session' => $session->refresh()];
    }

    /**
     * Check-out sesi PT: sesi dianggap selesai dan kuota berkurang.
     *
     * $sessionsUsed memungkinkan satu presensi memakai lebih dari satu sesi
     * (mis. dijadwalkan 07.00–08.00 tapi latihan sampai 09.00 = 2 sesi).
     */
    public function checkOut(AqwaPtSession $session, ?string $by = null, ?string $trainerNote = null, int $sessionsUsed = 1): array
    {
        if ($session->status !== AqwaPtSession::STATUS_ONGOING) {
            return ['ok' => false, 'message' => 'Sesi ini belum check-in.'];
        }

        $package = $session->package;

        if (! $package) {
            return ['ok' => false, 'message' => 'Paket PT untuk sesi ini tidak ditemukan.'];
        }

        $sessionsUsed = max(1, $sessionsUsed);

        $alreadyUsed = (int) $package->sessions()
            ->whereIn('status', [AqwaPtSession::STATUS_DONE, AqwaPtSession::STATUS_MISSED])
            ->sum('sessions_used');

        $remaining = max(0, (int) $package->total_sessions - $alreadyUsed);

        if ($sessionsUsed > $remaining) {
            return [
                'ok' => false,
                'message' => 'Sisa kuota hanya '.$remaining.' sesi. Tidak bisa memakai '.$sessionsUsed.' sesi untuk presensi ini.',
            ];
        }

        $now = $this->now();

        DB::transaction(function () use ($session, $now, $by, $trainerNote, $sessionsUsed, $package) {
            $session->update([
                'status' => AqwaPtSession::STATUS_DONE,
                'checked_out_at' => $now,
                'checked_out_by' => $by,
                'trainer_note' => $trainerNote ?? $session->trainer_note,
                'sessions_used' => $sessionsUsed,
            ]);

            // Peserta sesi grup: kuota masing-masing ikut terpotong.
            $session->participants()
                ->whereIn('status', [
                    AqwaPtSessionParticipant::STATUS_SCHEDULED,
                    AqwaPtSessionParticipant::STATUS_ONGOING,
                ])
                ->update([
                    'status' => AqwaPtSessionParticipant::STATUS_DONE,
                    'checked_out_at' => $now,
                    'checked_out_by' => $by,
                    'sessions_used' => $sessionsUsed,
                ]);

            $this->recalculatePackage($package);

            // Paket peserta lain juga dihitung ulang.
            $session->participants()
                ->where('pt_package_id', '!=', $package->id)
                ->with('package')
                ->get()
                ->each(fn (AqwaPtSessionParticipant $p) => $p->package
                    ? $this->recalculatePackage($p->package)
                    : null);
        });

        $message = 'Check-out sesi PT berhasil. Sesi dihitung selesai';

        if ($sessionsUsed > 1) {
            $message .= ' dan memakai '.$sessionsUsed.' sesi sekaligus';
        }

        return ['ok' => true, 'message' => $message.'.', 'session' => $session->refresh()];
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
                'sessions_used' => 1,
            ]);

            // Peserta sesi grup yang belum selesai ikut dianggap tidak hadir.
            $session->participants()
                ->whereIn('status', [
                    AqwaPtSessionParticipant::STATUS_SCHEDULED,
                    AqwaPtSessionParticipant::STATUS_ONGOING,
                ])
                ->update([
                    'status' => AqwaPtSessionParticipant::STATUS_MISSED,
                    'checked_out_by' => $by,
                    'sessions_used' => 1,
                ]);

            $package = $session->package;

            if ($package) {
                $this->recalculatePackage($package);
            }

            $session->participants()
                ->where('pt_package_id', '!=', $package?->id)
                ->with('package')
                ->get()
                ->each(fn (AqwaPtSessionParticipant $p) => $p->package
                    ? $this->recalculatePackage($p->package)
                    : null);
        });

        return ['ok' => true, 'message' => 'Sesi ditandai tidak hadir. Kuota tetap terpakai.', 'session' => $session->refresh()];
    }

    /**
     * Hitung ulang kuota terpakai sebuah paket.
     *
     * Sesi grup membuat satu sesi dipakai beberapa paket, jadi perhitungan
     * diambil dari tabel peserta. Sesi lama yang belum punya baris peserta
     * tetap dihitung dari tabel sesi supaya angka tidak hilang.
     */
    public function recalculatePackage(AqwaPtPackage $package): AqwaPtPackage
    {
        $fromParticipants = (int) AqwaPtSessionParticipant::query()
            ->where('pt_package_id', $package->id)
            ->whereIn('status', [AqwaPtSessionParticipant::STATUS_DONE, AqwaPtSessionParticipant::STATUS_MISSED])
            ->sum('sessions_used');

        $legacy = (int) $package->sessions()
            ->whereIn('status', [AqwaPtSession::STATUS_DONE, AqwaPtSession::STATUS_MISSED])
            ->whereDoesntHave('participants')
            ->sum('sessions_used');

        $used = $fromParticipants + $legacy;

        $package->update([
            'used_sessions' => $used,
            'status' => $used >= $package->total_sessions
                ? AqwaPtPackage::STATUS_COMPLETED
                : $package->status,
        ]);

        return $package->refresh();
    }

    /* ==================================================================
     | PESERTA SESI (SESI BERBARENGAN / GRUP)
     | ================================================================== */

    /**
     * Daftarkan pemilik sesi sebagai peserta.
     */
    public function ensureOwnerParticipant(AqwaPtSession $session): AqwaPtSessionParticipant
    {
        return AqwaPtSessionParticipant::firstOrCreate(
            [
                'pt_session_id' => $session->id,
                'user_id' => $session->user_id,
            ],
            [
                'pt_package_id' => $session->pt_package_id,
                'status' => $session->status === AqwaPtSession::STATUS_ONGOING
                    ? AqwaPtSessionParticipant::STATUS_ONGOING
                    : AqwaPtSessionParticipant::STATUS_SCHEDULED,
                'sessions_used' => 1,
                'checked_in_at' => $session->checked_in_at,
                'checked_in_by' => $session->checked_in_by,
            ]
        );
    }

    /**
     * Tambah member lain ke sesi yang sudah ada (sesi berbarengan).
     */
    public function addParticipant(AqwaPtSession $session, AqwaUser $user, ?string $by = null): array
    {
        if (in_array($session->status, [AqwaPtSession::STATUS_DONE, AqwaPtSession::STATUS_CANCELLED], true)) {
            return ['ok' => false, 'message' => 'Sesi ini sudah selesai atau dibatalkan.'];
        }

        if ((int) $user->id === (int) $session->user_id) {
            return ['ok' => false, 'message' => 'Member ini sudah menjadi pemilik sesi.'];
        }

        $exists = AqwaPtSessionParticipant::where('pt_session_id', $session->id)
            ->where('user_id', $user->id)
            ->exists();

        if ($exists) {
            return ['ok' => false, 'message' => $user->name.' sudah terdaftar di sesi ini.'];
        }

        $package = AqwaPtPackage::query()
            ->where('user_id', $user->id)
            ->whereIn('status', [AqwaPtPackage::STATUS_PENDING, AqwaPtPackage::STATUS_ACTIVE])
            ->orderByDesc('id')
            ->first();

        if (! $package) {
            return ['ok' => false, 'message' => $user->name.' belum punya paket PT aktif.'];
        }

        if (! $package->is_usable) {
            return ['ok' => false, 'message' => 'Paket PT '.$user->name.' sudah tidak bisa dipakai (kadaluwarsa atau kuota habis).'];
        }

        if ($package->trainer_id && $session->trainer_id && (int) $package->trainer_id !== (int) $session->trainer_id) {
            return [
                'ok' => false,
                'message' => $user->name.' di-assign ke coach lain. Sesi berbarengan harus memakai coach yang sama.',
            ];
        }

        if ($session->trainer && $session->trainer->gender !== $user->gender) {
            return [
                'ok' => false,
                'message' => 'Coach '.$session->trainer->name.' ('.$session->trainer->gender_label
                    .') tidak sesuai kategori '.$user->name.' ('.$user->gender_label.').',
            ];
        }

        if (! $user->canAttendOn($session->session_date)) {
            $label = $user->gender === 'ikhwan' ? 'ganjil (laki-laki)' : 'genap (perempuan)';

            return [
                'ok' => false,
                'message' => 'Tanggal '.$session->session_date->day.' tidak sesuai jadwal '.$label
                    .' untuk '.$user->name.'.',
            ];
        }

        $clash = AqwaPtSession::query()
            ->where('user_id', $user->id)
            ->whereDate('session_date', $session->session_date->toDateString())
            ->whereIn('status', [AqwaPtSession::STATUS_SCHEDULED, AqwaPtSession::STATUS_ONGOING])
            ->where('id', '!=', $session->id)
            ->get()
            ->first(fn (AqwaPtSession $s) => $this->overlaps(
                $s->start_time, $s->end_time, $session->start_time, $session->end_time
            ));

        if ($clash) {
            return [
                'ok' => false,
                'message' => $user->name.' sudah punya sesi lain di jam yang sama ('.$clash->time_range_label.').',
            ];
        }

        $participant = AqwaPtSessionParticipant::create([
            'pt_session_id' => $session->id,
            'user_id' => $user->id,
            'pt_package_id' => $package->id,
            'status' => $session->status === AqwaPtSession::STATUS_ONGOING
                ? AqwaPtSessionParticipant::STATUS_ONGOING
                : AqwaPtSessionParticipant::STATUS_SCHEDULED,
            'sessions_used' => 1,
            'added_by' => $by,
        ]);

        return [
            'ok' => true,
            'message' => $user->name.' ditambahkan ke sesi '.$session->time_range_label.'.',
            'participant' => $participant,
        ];
    }

    /**
     * Keluarkan peserta dari sesi (bukan pemilik sesi).
     */
    public function removeParticipant(AqwaPtSession $session, int $participantId): array
    {
        $participant = AqwaPtSessionParticipant::where('pt_session_id', $session->id)
            ->find($participantId);

        if (! $participant) {
            return ['ok' => false, 'message' => 'Peserta tidak ditemukan di sesi ini.'];
        }

        if ((int) $participant->user_id === (int) $session->user_id) {
            return ['ok' => false, 'message' => 'Pemilik sesi tidak bisa dikeluarkan. Batalkan sesinya kalau perlu.'];
        }

        if (in_array($participant->status, [AqwaPtSessionParticipant::STATUS_DONE, AqwaPtSessionParticipant::STATUS_MISSED], true)) {
            return ['ok' => false, 'message' => 'Peserta ini sudah menyelesaikan sesi, tidak bisa dikeluarkan.'];
        }

        $name = $participant->user?->name ?? 'Peserta';
        $participant->delete();

        return ['ok' => true, 'message' => $name.' dikeluarkan dari sesi ini.'];
    }

    /* ==================================================================
     | HELPER
     | ================================================================== */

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
