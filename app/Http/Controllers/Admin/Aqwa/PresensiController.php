<?php

namespace App\Http\Controllers\Admin\Aqwa;

use App\Http\Controllers\Controller;
use App\Models\Aqwa\AqwaAttendance;
use App\Models\Aqwa\AqwaUser;
use App\Services\Aqwa\AqwaAttendanceService;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Halaman resepsionis AQWA: scan QR, cari identitas, check-in / check-out.
 */
class PresensiController extends Controller
{
    public function __construct(protected AqwaAttendanceService $attendance) {}

    public function index(Request $request)
    {
        $now = $this->attendance->now();
        $today = $now->toDateString();

        $hasil = null;
        $status = null;

        if ($request->filled('q')) {
            $lookup = $this->attendance->lookup((string) $request->query('q'));

            if ($lookup['user']) {
                $hasil = $lookup;
                $status = $this->attendance->todayStatus($lookup['user']);
            }
        }

        // Presensi hari ini
        $riwayat = AqwaAttendance::with('user')
            ->whereDate('date', $today)
            ->orderByDesc('checked_in_at')
            ->limit(30)
            ->get();

        $diDalam = AqwaAttendance::with('user')
            ->whereDate('date', $today)
            ->whereNull('checked_out_at')
            ->orderBy('checked_in_at')
            ->get();

        $ringkasan = [
            'total' => AqwaAttendance::whereDate('date', $today)->count(),
            'di_dalam' => $diDalam->count(),
            'selesai' => AqwaAttendance::whereDate('date', $today)->whereNotNull('checked_out_at')->count(),
        ];

        // Sesi Personal Trainer hari ini (presensi terpisah dari presensi gym).
        $ptSessions = \App\Models\Aqwa\AqwaPtSession::with(['user', 'trainer', 'package'])
            ->whereDate('session_date', $today)
            ->whereIn('status', [
                \App\Models\Aqwa\AqwaPtSession::STATUS_SCHEDULED,
                \App\Models\Aqwa\AqwaPtSession::STATUS_ONGOING,
                \App\Models\Aqwa\AqwaPtSession::STATUS_DONE,
            ])
            ->orderBy('start_time')
            ->get();

        return view('admin.aqwa.presensi.index', compact(
            'now',
            'hasil',
            'status',
            'riwayat',
            'diDalam',
            'ringkasan',
            'ptSessions'
        ));
    }

    /**
     * Check-in sesi Personal Trainer.
     */
    public function ptCheckIn(int $sessionId)    {
        $session = \App\Models\Aqwa\AqwaPtSession::findOrFail($sessionId);

        $result = app(\App\Services\Aqwa\AqwaPtService::class)
            ->checkIn($session, auth()->user()?->name);

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    /**
     * Check-out sesi Personal Trainer (sesi dihitung selesai).
     *
     * Admin bisa menentukan berapa sesi yang terpakai — mis. jadwal 07.00–08.00
     * tapi latihan sampai 09.00 berarti 2 sesi dalam 1 presensi.
     */
    public function ptCheckOut(Request $request, int $sessionId)
    {
        $session = \App\Models\Aqwa\AqwaPtSession::findOrFail($sessionId);

        $data = $request->validate([
            'trainer_note' => ['nullable', 'string', 'max:500'],
            'sessions_used' => ['nullable', 'integer', 'min:1', 'max:10'],
        ], [
            'sessions_used.min' => 'Minimal 1 sesi.',
            'sessions_used.max' => 'Maksimal 10 sesi per presensi.',
        ]);

        $note = (string) ($data['trainer_note'] ?? '');
        $sessionsUsed = (int) ($data['sessions_used'] ?? 1);

        $result = app(\App\Services\Aqwa\AqwaPtService::class)
            ->checkOut($session, auth()->user()?->name, $note !== '' ? $note : null, $sessionsUsed);

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    /**
     * Cari member (dipakai untuk scan kamera via AJAX).
     */
    public function lookup(Request $request)
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:64'],
        ]);

        $lookup = $this->attendance->lookup($data['code']);

        if (! $lookup['user']) {
            return response()->json([
                'ok' => false,
                'message' => 'Data tidak ditemukan. Cek nomor member, kode tiket, nomor HP, atau email.',
            ], 404);
        }

        $user = $lookup['user'];
        $status = $this->attendance->todayStatus($user);

        return response()->json([
            'ok' => true,
            'source' => $lookup['source'],
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'initials' => $user->initials,
                'email' => $user->email,
                'phone' => $user->phone,
                'gender' => $user->gender,
                'gender_label' => $user->gender_label,
                'emergency' => [
                    'name' => $user->emergency_name,
                    'relation' => $user->emergency_relation,
                    'phone' => $user->emergency_phone,
                ],
            ],
            'access' => [
                'allowed' => $status['access']['ok'],
                'reason' => $status['access']['reason'],
                'type' => $status['access']['type'],
            ],
            'membership' => $lookup['membership'] ? [
                'member_code' => $lookup['membership']->member_code,
                'plan' => $lookup['membership']->plan?->name,
                'starts_at' => $lookup['membership']->starts_at->toDateString(),
                'ends_at' => $lookup['membership']->ends_at->toDateString(),
                'days_left' => $lookup['membership']->days_left,
                'is_active' => $lookup['membership']->is_active,
            ] : null,
            'order' => $lookup['order'] ? [
                'reference' => $lookup['order']->reference,
                'checkin_code' => $lookup['order']->checkin_code,
                'plan' => $lookup['order']->plan?->name,
                'visit_date' => $lookup['order']->visit_date?->toDateString(),
                'status' => $lookup['order']->status,
            ] : null,
            'attendance' => $status['attendance'] ? [
                'id' => $status['attendance']->id,
                'checked_in_at' => $status['attendance']->checked_in_at?->toIso8601String(),
                'checked_out_at' => $status['attendance']->checked_out_at?->toIso8601String(),
                'duration' => $status['attendance']->duration,
                'is_open' => $status['attendance']->is_open,
            ] : null,
            'sessions_today' => $status['sessions']->count(),
        ]);
    }

    public function checkIn(Request $request)
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:aq_users,id'],
        ]);

        $user = AqwaUser::findOrFail($data['user_id']);
        $result = $this->attendance->checkIn(
            $user,
            AqwaAttendanceService::SOURCE_ADMIN,
            auth()->user()->name ?? 'Admin Resepsionis'
        );

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => $result['ok'],
                'message' => $result['message'],
            ], $result['ok'] ? 200 : 422);
        }

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    public function checkOut(Request $request)
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:aq_users,id'],
        ]);

        $user = AqwaUser::findOrFail($data['user_id']);
        $result = $this->attendance->checkOut($user, auth()->user()->name ?? 'Admin Resepsionis');

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => $result['ok'],
                'message' => $result['message'],
            ], $result['ok'] ? 200 : 422);
        }

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    /**
     * Riwayat presensi per member.
     */
    public function history(Request $request, int $userId)
    {
        $user = AqwaUser::findOrFail($userId);

        $bulan = $request->filled('bulan')
            ? Carbon::createFromFormat('Y-m', $request->query('bulan'), 'Asia/Jakarta')->startOfMonth()
            : $this->attendance->now()->copy()->startOfMonth();

        $riwayat = AqwaAttendance::query()
            ->where('user_id', $user->id)
            ->whereBetween('date', [$bulan->toDateString(), $bulan->copy()->endOfMonth()->toDateString()])
            ->orderByDesc('date')
            ->orderByDesc('checked_in_at')
            ->get();

        return view('admin.aqwa.presensi.history', compact('user', 'riwayat', 'bulan'));
    }

    /**
     * Hapus satu baris presensi yang salah.
     *
     * Dipakai untuk membersihkan baris "check-in lalu langsung check-out"
     * akibat scan QR ganda. Hanya baris dengan durasi 0 (belum pernah
     * benar-benar dipakai) yang boleh dihapus, supaya riwayat kunjungan
     * yang sah tidak hilang.
     */
    public function destroyAttendance(Request $request, int $id)
    {
        $row = AqwaAttendance::findOrFail($id);

        $minutes = null;

        if ($row->checked_in_at && $row->checked_out_at) {
            $minutes = (int) $row->checked_in_at->diffInMinutes($row->checked_out_at);
        }

        $force = $request->boolean('force');

        if ($minutes !== null && $minutes > 0 && ! $force) {
            return back()->with('error', 'Presensi ini punya durasi '.$minutes.' menit, tidak bisa dihapus langsung. '
                .'Centang "hapus paksa" kalau memang data ini salah.');
        }

        $userId = $row->user_id;
        $row->delete();

        return redirect()
            ->route('admin.aqwa.presensi.history', $userId)
            ->with('success', 'Baris presensi dihapus.');
    }

    /**
     * Perbaiki jam check-out presensi yang salah.
     */
    public function updateAttendance(Request $request, int $id)
    {
        $row = AqwaAttendance::findOrFail($id);

        $data = $request->validate([
            'checked_in_at' => ['nullable', 'date_format:H:i'],
            'checked_out_at' => ['nullable', 'date_format:H:i'],
            'note' => ['nullable', 'string', 'max:255'],
        ], [
            'checked_in_at.date_format' => 'Format jam masuk harus HH:MM.',
            'checked_out_at.date_format' => 'Format jam keluar harus HH:MM.',
        ]);

        $date = $row->date->toDateString();

        $in = $data['checked_in_at'] ?? null;
        $out = $data['checked_out_at'] ?? null;

        if ($in !== null && $out !== null && $out <= $in) {
            return back()->with('error', 'Jam keluar harus setelah jam masuk.');
        }

        $row->update([
            'checked_in_at' => $in !== null ? $date.' '.$in.':00' : null,
            'checked_out_at' => $out !== null ? $date.' '.$out.':00' : null,
            'note' => $data['note'] ?? $row->note,
        ]);

        return back()->with('success', 'Presensi diperbarui.');
    }
}
