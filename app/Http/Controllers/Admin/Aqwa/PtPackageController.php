<?php

namespace App\Http\Controllers\Admin\Aqwa;

use App\Http\Controllers\Controller;
use App\Models\Aqwa\AqwaOrder;
use App\Models\Aqwa\AqwaPlan;
use App\Models\Aqwa\AqwaPtPackage;
use App\Models\Aqwa\AqwaPtSession;
use App\Models\Aqwa\AqwaPtTrainer;
use App\Models\Aqwa\AqwaUser;
use App\Services\Aqwa\AqwaPtService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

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
            'plans' => AqwaPlan::where('type', 'pt')->where('is_active', true)->orderBy('sort_order')->get(),
            'trainers' => AqwaPtTrainer::query()->active()->get(),
            // KPK hanya untuk paket membership 1 bulan dan tidak bisa digabung
            // dengan paket PT, jadi tidak boleh muncul di form paket PT.
            // Metode yang tidak tersedia (is_available = 0) juga disembunyikan.
            'methods' => \App\Models\Aqwa\AqwaPaymentMethod::query()
                ->where('code', '!=', 'kpk')
                ->where('is_available', true)
                ->orderBy('sort_order')
                ->get(),
        ]);
    }

    public function show(int $id)
    {
        $package = AqwaPtPackage::with(['user', 'trainer', 'plan', 'order'])->findOrFail($id);

        $sessions = $package->sessions()
            ->with(['trainer', 'participants.user'])
            ->get();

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
     * Tambah peserta ke sesi (sesi berbarengan / grup).
     */
    public function addParticipant(Request $request, int $id, int $sessionId)
    {
        $package = AqwaPtPackage::findOrFail($id);

        $session = $package->sessions()->with('trainer')->findOrFail($sessionId);

        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:aq_users,id'],
        ], [
            'user_id.required' => 'Pilih member yang ikut sesi ini.',
            'user_id.exists' => 'Member tidak ditemukan.',
        ]);

        $user = AqwaUser::findOrFail($data['user_id']);

        $result = $this->pt->addParticipant($session, $user, auth()->user()?->name);

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
    }

    /**
     * Keluarkan peserta dari sesi.
     */
    public function removeParticipant(int $id, int $sessionId, int $participantId)
    {
        $package = AqwaPtPackage::findOrFail($id);

        $session = $package->sessions()->findOrFail($sessionId);

        $result = $this->pt->removeParticipant($session, $participantId);

        return back()->with($result['ok'] ? 'success' : 'error', $result['message']);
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

    /**
     * Buat paket PT manual untuk member yang sudah ada.
     *
     * Dipakai kalau member membayar tunai/offline atau paketnya berasal dari
     * jalur lama sehingga tidak punya order online. Order PT lunas dibuat
     * otomatis supaya paket tetap punya jejak transaksi dan masuk rekap.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:aq_users,id'],
            'plan_id' => ['required', 'integer', 'exists:aq_mst_plans,id'],
            'paid_date' => ['required', 'date'],
            'trainer_id' => ['nullable', 'integer', 'exists:aq_pt_trainers,id'],
            'payment_method' => ['nullable', 'string', 'max:40'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'user_id.required' => 'Pilih member dulu.',
            'user_id.exists' => 'Member tidak ditemukan.',
            'plan_id.required' => 'Pilih paket PT.',
            'plan_id.exists' => 'Paket PT tidak ditemukan.',
            'paid_date.required' => 'Tanggal pembayaran wajib diisi.',
            'trainer_id.exists' => 'Personal Trainer tidak ditemukan.',
        ]);

        $user = AqwaUser::findOrFail($data['user_id']);
        $plan = AqwaPlan::where('type', 'pt')->findOrFail($data['plan_id']);

        // KPK hanya untuk paket membership 1 bulan dan tidak bisa digabung
        // dengan paket PT. Tolak juga metode yang tidak terdaftar.
        $methodCode = ($data['payment_method'] ?? null) ?: 'cash';
        $method = \App\Models\Aqwa\AqwaPaymentMethod::where('code', $methodCode)->first();

        if (! $method) {
            return back()->withInput()->with('error',
                'Metode pembayaran "'.$methodCode.'" tidak dikenal.');
        }

        if ($method->code === 'kpk') {
            return back()->withInput()->with('error',
                'KPK tidak bisa dipakai untuk paket PT. KPK hanya untuk paket membership 1 bulan.');
        }

        if (! $method->is_available) {
            return back()->withInput()->with('error',
                'Metode pembayaran "'.$method->name.'" sedang tidak tersedia.');
        }

        // Cegah paket ganda: satu member hanya boleh punya satu paket aktif.
        $existing = AqwaPtPackage::where('user_id', $user->id)
            ->whereIn('status', [AqwaPtPackage::STATUS_PENDING, AqwaPtPackage::STATUS_ACTIVE])
            ->first();

        if ($existing) {
            return back()->withInput()->with('error',
                $user->name.' masih punya paket PT "'.$existing->package_name
                .'" yang belum selesai. Selesaikan atau batalkan dulu.');
        }

        $trainer = ($data['trainer_id'] ?? null) ? AqwaPtTrainer::find($data['trainer_id']) : null;

        // PT harus sesuai gender member.
        if ($trainer && $trainer->gender !== $user->gender) {
            return back()->withInput()->with('error',
                'Personal Trainer '.$trainer->name.' tidak sesuai kategori member ('
                .$user->gender_label.').');
        }

        $adminName = auth()->user()->name ?? 'Admin';
        $paidAt = Carbon::parse($data['paid_date'], 'Asia/Jakarta')->startOfDay();
        $amount = (int) $plan->effective_price;

        $package = DB::transaction(function () use ($user, $plan, $paidAt, $amount, $methodCode, $trainer, $adminName, $data) {
            $order = AqwaOrder::create([
                'reference' => 'AQW-PT-'.$paidAt->format('ymd').'-'.strtoupper(Str::random(6)),
                'user_id' => $user->id,
                'plan_id' => $plan->id,
                'pt_plan_id' => $plan->id,
                'pt_amount' => $amount,
                'amount' => $amount,
                'base_amount' => $amount,
                'discount' => 0,
                'unique_code' => null,
                'fee' => 0,
                'total' => $amount,
                'paid_total' => $amount,
                'payment_status' => 'paid',
                'status' => 'paid',
                'payment_type' => 'manual',
                'payment_method' => $methodCode,
                'paid_at' => $paidAt,
                'verified_at' => now('Asia/Jakarta'),
                'verified_by_name' => $adminName,
                'admin_note' => $data['note'] ?? 'Paket PT dibuat manual oleh admin',
            ]);

            return AqwaPtPackage::create([
                'user_id' => $user->id,
                'order_id' => $order->id,
                'plan_id' => $plan->id,
                'trainer_id' => $trainer?->id,
                'package_name' => $plan->name,
                'total_sessions' => max(1, (int) $plan->session_count),
                'used_sessions' => 0,
                'session_duration_minutes' => max(1, (int) ($plan->session_duration_minutes ?: 60)),
                'starts_at' => $paidAt->toDateString(),
                'expires_at' => $paidAt->copy()->addMonthsNoOverflow(max(1, (int) $plan->validity_months))->toDateString(),
                'status' => $trainer ? AqwaPtPackage::STATUS_ACTIVE : AqwaPtPackage::STATUS_PENDING,
                'assigned_at' => $trainer ? now('Asia/Jakarta') : null,
                'assigned_by' => $trainer ? $adminName : null,
                'note' => $data['note'] ?? 'Paket dibuat manual oleh admin (tanpa checkout online)',
            ]);
        });

        return redirect()
            ->route('admin.aqwa.pt.show', $package->id)
            ->with('success', 'Paket PT '.$plan->name.' untuk '.$user->name.' berhasil dibuat.');
    }
}
