<?php

namespace App\Services\Aqwa;

use App\Models\Aqwa\AqwaAttendance;
use App\Models\Aqwa\AqwaMembership;
use App\Models\Aqwa\AqwaOrder;
use App\Models\Aqwa\AqwaUser;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Satu sumber kebenaran untuk presensi AQWA di sisi admin.
 *
 * Aturan:
 *  - Member boleh check-in berkali-kali sehari (pagi & malam).
 *  - Tiket visit hanya sekali pakai.
 *  - Satu sesi terbuka pada satu waktu.
 *  - Jadwal ganjil/genap: ikhwan ganjil, akhwat genap.
 */
class AqwaAttendanceService
{
    public const SOURCE_MEMBER = 'member';
    public const SOURCE_VISIT = 'visit';
    public const SOURCE_ADMIN = 'admin';
    public const SOURCE_QR = 'qr';

    public function now(): Carbon
    {
        return Carbon::now('Asia/Jakarta');
    }

    /**
     * Cek apakah user boleh masuk hari ini.
     *
     * @return array{ok:bool,reason:?string,type:?string,membership:?AqwaMembership,order:?AqwaOrder}
     */
    public function accessFor(AqwaUser $user, ?Carbon $at = null): array
    {
        $at = ($at ?? $this->now())->copy();
        $today = $at->toDateString();

        $membership = AqwaMembership::query()
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->whereDate('starts_at', '<=', $today)
            ->whereDate('ends_at', '>=', $today)
            ->orderByDesc('ends_at')
            ->first();

        if ($membership) {
            return [
                'ok' => true,
                'reason' => null,
                'type' => self::SOURCE_MEMBER,
                'membership' => $membership,
                'order' => null,
            ];
        }

        $visit = AqwaOrder::query()
            ->where('user_id', $user->id)
            ->where('status', 'paid')
            ->whereDate('visit_date', $today)
            ->whereHas('plan', fn ($q) => $q->where('type', 'visit'))
            ->whereDoesntHave('attendances')
            ->latest('id')
            ->first();

        if ($visit) {
            return [
                'ok' => true,
                'reason' => null,
                'type' => self::SOURCE_VISIT,
                'membership' => null,
                'order' => $visit,
            ];
        }

        return [
            'ok' => false,
            'reason' => $this->rejectReason($user, $at),
            'type' => null,
            'membership' => null,
            'order' => null,
        ];
    }

    protected function rejectReason(AqwaUser $user, Carbon $at): string
    {
        $today = $at->toDateString();

        $expired = AqwaMembership::query()
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->whereDate('ends_at', '<', $today)
            ->orderByDesc('ends_at')
            ->first();

        if ($expired) {
            return 'Membership berakhir pada '.$expired->ends_at->translatedFormat('d F Y').'.';
        }

        $future = AqwaMembership::query()
            ->where('user_id', $user->id)
            ->where('status', 'active')
            ->whereDate('starts_at', '>', $today)
            ->orderBy('starts_at')
            ->first();

        if ($future) {
            return 'Membership baru aktif pada '.$future->starts_at->translatedFormat('d F Y').'.';
        }

        $usedVisit = AqwaOrder::query()
            ->where('user_id', $user->id)
            ->where('status', 'paid')
            ->whereDate('visit_date', $today)
            ->whereHas('plan', fn ($q) => $q->where('type', 'visit'))
            ->whereHas('attendances')
            ->latest('id')
            ->first();

        if ($usedVisit) {
            return 'Tiket visit hari ini sudah dipakai. Tiket visit hanya berlaku sekali kunjungan.';
        }

        $visitLain = AqwaOrder::query()
            ->where('user_id', $user->id)
            ->where('status', 'paid')
            ->whereNotNull('visit_date')
            ->whereHas('plan', fn ($q) => $q->where('type', 'visit'))
            ->latest('visit_date')
            ->first();

        if ($visitLain) {
            return 'Tiket visit untuk '.$visitLain->visit_date->translatedFormat('d F Y').', bukan hari ini.';
        }

        return 'Belum ada membership aktif atau tiket visit untuk hari ini.';
    }

    /**
     * Check-in. Member boleh berkali-kali sehari, visit hanya sekali.
     *
     * @return array{ok:bool,message:string,attendance:?AqwaAttendance,access:array}
     */
    public function checkIn(AqwaUser $user, string $source = self::SOURCE_ADMIN, ?string $by = null): array
    {
        $at = $this->now();
        $today = $at->toDateString();

        if (! $user->canAttendOn($at)) {
            $label = $user->gender === 'ikhwan' ? 'ganjil (laki-laki)' : 'genap (perempuan)';

            return [
                'ok' => false,
                'message' => 'Hari ini tanggal '.$at->day.'. Jadwal member tanggal '.$label.'.',
                'attendance' => null,
                'access' => [],
            ];
        }

        $access = $this->accessFor($user, $at);

        if (! $access['ok']) {
            return ['ok' => false, 'message' => $access['reason'], 'attendance' => null, 'access' => $access];
        }

        $open = $this->openSession($user, $at);

        if ($open) {
            return [
                'ok' => true,
                'message' => 'Member masih di dalam gym sejak pukul '.$open->checked_in_at->format('H:i').'. Check-out dulu.',
                'attendance' => $open,
                'access' => $access,
            ];
        }

        if ($access['type'] === self::SOURCE_VISIT) {
            $used = AqwaAttendance::query()->where('order_id', $access['order']->id)->exists();

            if ($used) {
                return [
                    'ok' => false,
                    'message' => 'Tiket visit ini sudah dipakai. Hanya berlaku satu kali kunjungan.',
                    'attendance' => null,
                    'access' => $access,
                ];
            }
        }

        $attendance = AqwaAttendance::create([
            'user_id' => $user->id,
            'membership_id' => $access['membership']?->id,
            'order_id' => $access['order']?->id,
            'date' => $today,
            'checked_in_at' => $at,
            'source' => $access['type'] === self::SOURCE_VISIT ? self::SOURCE_VISIT : $source,
            'checked_in_by' => $by,
        ]);

        $sesi = AqwaAttendance::query()
            ->where('user_id', $user->id)
            ->whereDate('date', $today)
            ->count();

        $message = 'Check-in berhasil pukul '.$at->format('H:i').'.';

        if ($sesi > 1) {
            $message = 'Check-in sesi ke-'.$sesi.' berhasil pukul '.$at->format('H:i').'.';
        }

        return [
            'ok' => true,
            'message' => $message,
            'attendance' => $attendance,
            'access' => $access,
        ];
    }

    /**
     * @return array{ok:bool,message:string,attendance:?AqwaAttendance}
     */
    public function checkOut(AqwaUser $user, ?string $by = null): array
    {
        $at = $this->now();
        $attendance = $this->openSession($user, $at);

        if (! $attendance) {
            $last = AqwaAttendance::query()
                ->where('user_id', $user->id)
                ->whereDate('date', $at->toDateString())
                ->orderByDesc('checked_in_at')
                ->first();

            if ($last?->checked_out_at) {
                return [
                    'ok' => false,
                    'message' => 'Sudah check-out pukul '.$last->checked_out_at->format('H:i').'.',
                    'attendance' => $last,
                ];
            }

            return ['ok' => false, 'message' => 'Belum ada check-in hari ini.', 'attendance' => null];
        }

        $attendance->update([
            'checked_out_at' => $at,
            'checked_out_by' => $by,
        ]);

        return [
            'ok' => true,
            'message' => 'Check-out pukul '.$at->format('H:i').' ('.$attendance->duration.').',
            'attendance' => $attendance,
        ];
    }

    public function openSession(AqwaUser $user, ?Carbon $at = null): ?AqwaAttendance
    {
        $at = $at ?? $this->now();

        return AqwaAttendance::query()
            ->where('user_id', $user->id)
            ->whereDate('date', $at->toDateString())
            ->whereNull('checked_out_at')
            ->orderByDesc('checked_in_at')
            ->first();
    }

    /**
     * @return Collection<int, AqwaAttendance>
     */
    public function todaySessions(AqwaUser $user, ?Carbon $at = null): Collection
    {
        $at = $at ?? $this->now();

        return AqwaAttendance::query()
            ->where('user_id', $user->id)
            ->whereDate('date', $at->toDateString())
            ->orderBy('checked_in_at')
            ->get();
    }

    /**
     * @return array{checked_in:bool,checked_out:bool,attendance:?AqwaAttendance,sessions:Collection,access:array}
     */
    public function todayStatus(AqwaUser $user): array
    {
        $at = $this->now();
        $sessions = $this->todaySessions($user, $at);
        $open = $sessions->firstWhere('checked_out_at', null);

        return [
            'checked_in' => $open !== null,
            'checked_out' => $sessions->isNotEmpty() && $open === null,
            'attendance' => $open ?? $sessions->last(),
            'sessions' => $sessions,
            'access' => $this->accessFor($user, $at),
        ];
    }

    /**
     * Cari member dari kode scan atau identitas yang disebutkan.
     * Menerima: member_code, checkin_code, reference, nomor HP, email, ID user.
     *
     * @return array{user:?AqwaUser,source:?string,membership:?AqwaMembership,order:?AqwaOrder}
     */
    public function lookup(string $code): array
    {
        $code = trim($code);

        if ($code === '') {
            return ['user' => null, 'source' => null, 'membership' => null, 'order' => null];
        }

        $membership = AqwaMembership::with('plan')->where('member_code', $code)->first();

        if ($membership?->user) {
            return [
                'user' => $membership->user,
                'source' => 'member',
                'membership' => $membership,
                'order' => null,
            ];
        }

        // Nomor member sekarang permanen di aq_users.member_code, jadi cari
        // di sana juga (baris membership bisa belum ada / sudah kedaluwarsa).
        $byCode = AqwaUser::where('member_code', $code)->first();

        if ($byCode) {
            $active = AqwaMembership::with('plan')
                ->where('user_id', $byCode->id)
                ->orderByDesc('ends_at')
                ->first();

            return [
                'user' => $byCode,
                'source' => 'member',
                'membership' => $active,
                'order' => null,
            ];
        }

        $order = AqwaOrder::with('plan', 'user')
            ->where('checkin_code', $code)
            ->orWhere('reference', $code)
            ->first();

        if ($order?->user) {
            return [
                'user' => $order->user,
                'source' => $order->plan?->is_visit ? 'visit' : 'order',
                'membership' => null,
                'order' => $order,
            ];
        }

        $phone = $this->normalizePhone($code);

        if ($phone !== null) {
            $user = AqwaUser::query()
                ->where(function ($q) use ($code, $phone) {
                    $q->where('phone', $code)
                        ->orWhere('phone', $phone)
                        ->orWhere('phone', '0'.$phone)
                        ->orWhere('phone', '62'.$phone)
                        ->orWhere('phone', '+62'.$phone);
                })
                ->first();

            if ($user) {
                return ['user' => $user, 'source' => 'phone', 'membership' => null, 'order' => null];
            }
        }

        if (str_contains($code, '@')) {
            $user = AqwaUser::where('email', $code)->first();

            if ($user) {
                return ['user' => $user, 'source' => 'email', 'membership' => null, 'order' => null];
            }
        }

        if (ctype_digit($code)) {
            $user = AqwaUser::find((int) $code);

            if ($user) {
                return ['user' => $user, 'source' => 'user', 'membership' => null, 'order' => null];
            }
        }

        // Terakhir: cari berdasarkan nama, supaya petugas tetap bisa
        // menemukan member yang lupa membawa kartu / kode member.
        if (mb_strlen($code) >= 3) {
            $user = AqwaUser::query()
                ->where('name', 'like', '%'.$code.'%')
                ->orderBy('name')
                ->first();

            if ($user) {
                return ['user' => $user, 'source' => 'name', 'membership' => null, 'order' => null];
            }
        }

        return ['user' => null, 'source' => null, 'membership' => null, 'order' => null];
    }

    protected function normalizePhone(string $code): ?string
    {
        $digits = preg_replace('/\D/', '', $code);

        if ($digits === null || strlen($digits) < 8) {
            return null;
        }

        if (str_starts_with($digits, '62')) {
            $digits = substr($digits, 2);
        } elseif (str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        }

        return $digits !== '' ? $digits : null;
    }
}
