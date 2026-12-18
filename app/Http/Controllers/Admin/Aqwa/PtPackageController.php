<?php

namespace App\Http\Controllers\Admin\Aqwa;

use App\Http\Controllers\Controller;
use App\Models\Aqwa\AqwaPtPackage;
use App\Models\Aqwa\AqwaPtSession;
use App\Models\Aqwa\AqwaPtTrainer;
use App\Services\Aqwa\AqwaPtService;
use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Pengelolaan paket Personal Trainer milik member.
 *
 * Admin bisa:
 *  - assign / ganti Personal Trainer
 *  - menjadwalkan sesi
 *  - membatalkan sesi
 *  - menandai sesi tidak hadir
 */
class PtPackageController extends Controller
{
    public function __construct(protected AqwaPtService $pt) {}

    public function index(Request $request)
    {
        $status = (string) $request->query('status', 'active');
        $search = trim((string) $request->query('q', ''));

        $query = AqwaPtPackage::query()->with(['user', 'trainer', 'plan'])->orderByDesc('id');

        if ($status === 'active') {
            $query->whereIn('status', [AqwaPtPackage::STATUS_PENDING, AqwaPtPackage::STATUS_ACTIVE]);
        } elseif ($status === 'done') {
            $query->whereIn('status', [AqwaPtPackage::STATUS_COMPLETED, AqwaPtPackage::STATUS_EXPIRED]);
        } elseif ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('package_name', 'like', '%'.$search.'%')
                    ->orWhereHas('user', fn ($u) => $u->where('name', 'like', '%'.$search.'%')
                        ->orWhere('phone', 'like', '%'.$search.'%')
                        ->orWhere('member_code', 'like', '%'.$search.'%'));
            });
        }

        $items = $query->paginate(20)->withQueryString();

        $stats = [
            'pending' => AqwaPtPackage::where('status', AqwaPtPackage::STATUS_PENDING)->count(),
            'active' => AqwaPtPackage::where('status', AqwaPtPackage::STATUS_ACTIVE)->count(),
            'completed' => AqwaPtPackage::where('status', AqwaPtPackage::STATUS_COMPLETED)->count(),
            'expired' => AqwaPtPackage::where('status', AqwaPtPackage::STATUS_EXPIRED)->count(),
        ];

        return view('admin.aqwa.pt.index', [
            'items' => $items,
            'stats' => $stats,
            'status' => $status,
            'search' => $search,
        ]);
    }

    public function show(int $id)
    {
        $package = AqwaPtPackage::with(['user', 'trainer', 'plan', 'order'])->findOrFail($id);

        $sessions = $package->sessions()->with('trainer')->get();

        // Trainer yang sesuai gender member.
        $trainers = $package->user
            ? AqwaPtTrainer::query()->active()->gender($package->user->gender)->get()
            : collect();

        return view('admin.aqwa.pt.show', [
            'package' => $package,
            'sessions' => $sessions,
            'trainers' => $trainers,
        ]);
    }

    /**
     * Assign / ganti Personal Trainer.
     */
    public function assign(Request $request, int $id)
    {
        $package = AqwaPtPackage::with('user')->findOrFail($id);

        $data = $request->validate([
            'trainer_id' => ['required', 'exists:aq_pt_trainers,id'],
        ], [
            'trainer_id.required' => 'Pilih Personal Trainer dulu.',
        ]);

        $trainer = AqwaPtTrainer::findOrFail($data['trainer_id']);

        try {
            $this->pt->assignTrainer($package, $trainer, auth()->user()?->name);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first());
        }

        // Beri tahu member PT-nya sudah ditugaskan.
        try {
            app(\App\Services\Aqwa\AqwaAdminNotifier::class)->ptAssigned($package->refresh());
        } catch (\Throwable $e) {
            \Log::warning('Notifikasi assign PT gagal', ['package' => $package->id, 'error' => $e->getMessage()]);
        }

        return back()->with('success', 'Personal Trainer '.$trainer->name.' di-assign ke '.($package->user?->name ?? 'member').'.');
    }

    /**
     * Jadwalkan sesi baru.
     */
    public function schedule(Request $request, int $id)
    {
        $package = AqwaPtPackage::with('user')->findOrFail($id);

        $data = $request->validate([
            'session_date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'duration_minutes' => ['nullable', 'integer', 'min:15', 'max:240'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'session_date.required' => 'Tanggal sesi wajib diisi.',
            'start_time.required' => 'Jam mulai wajib diisi.',
        ]);

        try {
            $session = $this->pt->scheduleSession(
                $package,
                Carbon::parse($data['session_date'], 'Asia/Jakarta'),
                $data['start_time'],
                isset($data['duration_minutes']) ? (int) $data['duration_minutes'] : null,
                $data['note'] ?? null,
                auth()->user()?->name,
            );
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first());
        }

        try {
            app(\App\Services\Aqwa\AqwaAdminNotifier::class)->ptSessionScheduled($session);
        } catch (\Throwable $e) {
            \Log::warning('Notifikasi jadwal PT gagal', ['session' => $session->id, 'error' => $e->getMessage()]);
        }

        return back()->with('success', 'Sesi PT berhasil dijadwalkan.');
    }

    /**
     * Ubah jadwal sesi.
     */
    public function reschedule(Request $request, int $id, int $sessionId)
    {
        $package = AqwaPtPackage::findOrFail($id);
        $session = AqwaPtSession::where('pt_package_id', $package->id)->findOrFail($sessionId);

        $data = $request->validate([
            'session_date' => ['required', 'date'],
            'start_time' => ['required', 'date_format:H:i'],
            'duration_minutes' => ['nullable', 'integer', 'min:15', 'max:240'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $this->pt->rescheduleSession(
                $session,
                Carbon::parse($data['session_date'], 'Asia/Jakarta'),
                $data['start_time'],
                isset($data['duration_minutes']) ? (int) $data['duration_minutes'] : null,
                $data['note'] ?? null,
            );
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first());
        }

        try {
            app(\App\Services\Aqwa\AqwaAdminNotifier::class)->ptSessionRescheduled($session->refresh());
        } catch (\Throwable $e) {
            \Log::warning('Notifikasi ubah jadwal PT gagal', ['session' => $session->id, 'error' => $e->getMessage()]);
        }

        return back()->with('success', 'Jadwal sesi diperbarui.');
    }

    /**
     * Batalkan sesi.
     */
    public function cancelSession(Request $request, int $id, int $sessionId)
    {
        $package = AqwaPtPackage::findOrFail($id);
        $session = AqwaPtSession::where('pt_package_id', $package->id)->findOrFail($sessionId);

        $reason = (string) $request->input('reason', '');

        try {
            $this->pt->cancelSession($session, $reason !== '' ? $reason : null);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return back()->with('error', collect($e->errors())->flatten()->first());
        }

        try {
            app(\App\Services\Aqwa\AqwaAdminNotifier::class)->ptSessionCancelled($session->refresh(), $reason !== '' ? $reason : null);
        } catch (\Throwable $e) {
            \Log::warning('Notifikasi batal sesi PT gagal', ['session' => $session->id, 'error' => $e->getMessage()]);
        }

        return back()->with('success', 'Sesi dibatalkan.');
    }

    /**
     * Tandai sesi tidak hadir.
     */
    public function markMissed(int $id, int $sessionId)
    {
        $package = AqwaPtPackage::findOrFail($id);
        $session = AqwaPtSession::where('pt_package_id', $package->id)->findOrFail($sessionId);

        $result = $this->pt->markMissed($session, auth()->user()?->name);

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    /**
     * Koreksi sesi yang sudah selesai / tidak hadir (salah tekan).
     */
    public function reopenSession(Request $request, int $id, int $sessionId)
    {
        $package = AqwaPtPackage::findOrFail($id);
        $session = AqwaPtSession::where('pt_package_id', $package->id)->findOrFail($sessionId);

        $reason = (string) $request->input('reason', '');

        $result = $this->pt->reopenSession($session, $reason !== '' ? $reason : null);

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    /**
     * Batalkan paket PT (mis. salah assign / member batal).
     */
    public function cancel(Request $request, int $id)
    {
        $package = AqwaPtPackage::findOrFail($id);

        $data = $request->validate([
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $package->update([
            'status' => AqwaPtPackage::STATUS_CANCELLED,
            'note' => $data['note'] ?? $package->note,
        ]);

        return back()->with('success', 'Paket PT dibatalkan.');
    }
}
