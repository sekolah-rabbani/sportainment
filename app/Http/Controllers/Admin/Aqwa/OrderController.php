<?php

namespace App\Http\Controllers\Admin\Aqwa;

use App\Http\Controllers\Controller;
use App\Models\Aqwa\AqwaMembership;
use App\Models\Aqwa\AqwaOrder;
use App\Models\Aqwa\AqwaPlan;
use App\Services\Aqwa\AqwaAttendanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class OrderController extends Controller
{
    public function __construct(protected AqwaAttendanceService $attendance) {}

    public function index(Request $request)
    {
        $query = AqwaOrder::with('user', 'plan');

        $status = $request->query('status', 'all');

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($request->filled('payment')) {
            $query->where('payment_type', $request->query('payment'));
        }

        if ($request->filled('q')) {
            $q = trim((string) $request->query('q'));
            $query->where(function ($sub) use ($q) {
                $sub->where('reference', 'like', "%{$q}%")
                    ->orWhere('checkin_code', 'like', "%{$q}%")
                    ->orWhereHas('user', function ($u) use ($q) {
                        $u->where('name', 'like', "%{$q}%")
                            ->orWhere('email', 'like', "%{$q}%")
                            ->orWhere('phone', 'like', "%{$q}%");
                    });
            });
        }

        $orders = $query->latest('created_at')->paginate(20)->withQueryString();

        $hitung = [
            'all' => AqwaOrder::count(),
            'unpaid' => AqwaOrder::where('status', 'unpaid')->count(),
            'paid' => AqwaOrder::where('status', 'paid')->count(),
            'expired' => AqwaOrder::where('status', 'expired')->count(),
            'failed' => AqwaOrder::where('status', 'failed')->count(),
        ];

        $menungguVerifikasi = AqwaOrder::where('status', 'unpaid')
            ->whereIn('payment_type', ['cash', 'manual'])
            ->whereNotNull('claimed_paid_at')
            ->count();

        return view('admin.aqwa.order.index', compact(
            'orders',
            'hitung',
            'status',
            'menungguVerifikasi'
        ));
    }

    public function show(int $id)
    {
        $order = AqwaOrder::with('user', 'plan', 'memberships', 'attendances')->findOrFail($id);

        return view('admin.aqwa.order.show', compact('order'));
    }

    /**
     * Sajikan bukti transfer dari member.
     *
     * File fisiknya bisa berada di project aqwa, jadi dibaca lewat SharedImage
     * dan diteruskan sebagai response, bukan URL publik.
     */
    public function proof(int $id): \Illuminate\Http\Response
    {
        $order = AqwaOrder::findOrFail($id);

        $data = \App\Support\SharedImage::contents(
            $order->proof_path,
            null,
            (string) config('aqwa.public_url')
        );

        if ($data === null) {
            abort(404, 'Bukti transfer tidak ditemukan.');
        }

        return response($data, 200, [
            'Content-Type' => \App\Support\SharedImage::mimeFrom((string) $order->proof_path),
            'Cache-Control' => 'private, max-age=300',
        ]);
    }

    /**
     * Verifikasi pembayaran (cash / transfer manual) → aktifkan membership.
     *
     * Admin memasukkan nominal diterima (bisa beda dari total tagihan) dan
     * tanggal transaksi masuk (patokan tanggal membership).
     */
    public function verify(Request $request, int $id)
    {
        $order = AqwaOrder::with('plan', 'user')->findOrFail($id);

        if ($order->status === 'paid') {
            return back()->with('warning', 'Pesanan ini sudah lunas.');
        }

        $data = $request->validate([
            'paid_amount' => ['nullable', 'integer', 'min:0'],
            'payment_date' => ['nullable', 'date'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'paid_amount.integer' => 'Nominal diterima harus berupa angka.',
            'payment_date.date' => 'Tanggal transaksi tidak valid.',
        ]);

        $now = $this->attendance->now();

        // Default: nominal = total tagihan, tanggal = hari ini.
        $paidAmount = (int) ($data['paid_amount'] ?? $order->total);
        $paymentDate = isset($data['payment_date'])
            ? \Carbon\Carbon::parse($data['payment_date'], 'Asia/Jakarta')->startOfDay()
            : $now->copy()->startOfDay();

        $amountNote = null;

        if ($paidAmount !== (int) $order->total) {
            $diff = $paidAmount - (int) $order->total;
            $amountNote = 'Nominal diterima Rp '.number_format($paidAmount, 0, ',', '.')
                .' (selisih '.($diff > 0 ? '+' : '−').'Rp '.number_format(abs($diff), 0, ',', '.').')';
        }

        DB::transaction(function () use ($order, $now, $data, $paidAmount, $paymentDate, $amountNote) {
            $order->update([
                'status' => 'paid',
                'paid_at' => $paymentDate,
                'verified_at' => $now,
                'verified_by_name' => auth()->user()->name ?? 'Admin',
                'admin_note' => $data['note'] ?? $order->admin_note,
                'paid_amount' => $paidAmount,
                'payment_date' => $paymentDate->toDateString(),
                'amount_note' => $amountNote,
            ]);

            // Aktifkan membership kalau paketnya membership
            if ($order->plan && ! $order->plan->is_visit) {
                $this->activateMembership($order, $paymentDate);
            }

            // Arsip lampiran dokumen untuk transaksi ini.
            app(\App\Services\Aqwa\AqwaMemberDocumentService::class)->recordForOrder($order, $paymentDate);
        });

        $message = 'Pembayaran diverifikasi. '
            .($order->plan?->is_visit ? 'Tiket visit aktif.' : 'Membership diaktifkan mulai '.$paymentDate->translatedFormat('d F Y').'.');

        if ($amountNote) {
            $message .= ' '.$amountNote.'.';
        }

        // Info ke grup admin Telegram (tidak pernah menggagalkan verifikasi).
        try {
            $membership = $order->memberships()->latest('id')->first();

            $lines = [
                '<b>✅ Pembayaran diverifikasi (admin)</b>',
                '',
                '<b>Referensi</b>: '.e((string) $order->reference),
                '<b>Member</b>: '.e((string) $order->user?->name),
                '<b>Paket</b>: '.e((string) $order->plan?->name),
                '<b>Diterima</b>: Rp'.number_format($paidAmount, 0, ',', '.'),
                '<b>Tanggal</b>: '.$paymentDate->translatedFormat('d F Y'),
            ];

            if ($membership) {
                $lines[] = '<b>Kode member</b>: '.e((string) $membership->member_code);
            }

            $lines[] = '<b>Oleh</b>: '.e((string) (auth()->user()->name ?? 'Admin'));
            $lines[] = '';
            $lines[] = '<i>'.now('Asia/Jakarta')->translatedFormat('d F Y, H:i').' WIB</i>';

            app(\App\Services\Aqwa\AqwaTelegramService::class)->toAdmin(implode("\n", $lines), 'order.paid');
        } catch (\Throwable $e) {
            \Log::warning('Telegram verifikasi gagal', ['error' => $e->getMessage()]);
        }

        return back()->with('success', $message);
    }

    public function reject(Request $request, int $id)
    {
        $order = AqwaOrder::findOrFail($id);

        $data = $request->validate([
            'note' => ['required', 'string', 'max:500'],
        ], [
            'note.required' => 'Alasan penolakan wajib diisi.',
        ]);

        $order->update([
            'status' => 'failed',
            'admin_note' => $data['note'],
            'verified_at' => $this->attendance->now(),
            'verified_by_name' => auth()->user()->name ?? 'Admin',
        ]);

        try {
            app(\App\Services\Aqwa\AqwaTelegramService::class)->toAdmin(implode("\n", [
                '<b>❌ Pesanan ditolak (admin)</b>',
                '',
                '<b>Referensi</b>: '.e((string) $order->reference),
                '<b>Member</b>: '.e((string) $order->user?->name),
                '<b>Alasan</b>: '.e((string) $data['note']),
                '<b>Oleh</b>: '.e((string) (auth()->user()->name ?? 'Admin')),
                '',
                '<i>'.now('Asia/Jakarta')->translatedFormat('d F Y, H:i').' WIB</i>',
            ]), 'order.rejected');
        } catch (\Throwable $e) {
            \Log::warning('Telegram penolakan gagal', ['error' => $e->getMessage()]);
        }

        return back()->with('success', 'Pesanan ditolak.');
    }

    /**
     * Buat membership dari order yang sudah lunas.
     * Aturan: 1 bulan = 30 hari, mulai dari tanggal pembayaran diverifikasi.
     * Kalau member masih punya membership aktif, paket baru ditumpuk.
     */
    protected function activateMembership(AqwaOrder $order, \Carbon\Carbon $now): void
    {
        $plan = $order->plan;

        if (! $plan) {
            return;
        }

        // Sudah pernah dibuat untuk order ini?
        if (AqwaMembership::where('order_id', $order->id)->exists()) {
            return;
        }

        $days = $plan->duration_days;
        $today = $now->copy()->startOfDay();

        $aktif = AqwaMembership::query()
            ->where('user_id', $order->user_id)
            ->where('status', 'active')
            ->whereDate('ends_at', '>=', $today->toDateString())
            ->orderByDesc('ends_at')
            ->first();

        $start = $aktif ? $aktif->ends_at->copy()->addDay() : $today->copy();
        $end = $start->copy()->addDays($days - 1);

        // Nomor member permanen: pakai yang sudah ada, atau buat baru sekali.
        $user = $order->user;
        $memberCode = $user?->permanentMemberCode();

        if (! $memberCode) {
            $memberCode = \App\Support\MemberCode::generate($user?->gender, $now);

            if ($user) {
                $user->update(['member_code' => $memberCode]);
            }
        }

        AqwaMembership::create([
            'user_id' => $order->user_id,
            'plan_id' => $plan->id,
            'order_id' => $order->id,
            'member_code' => $memberCode,
            'starts_at' => $start->toDateString(),
            'ends_at' => $end->toDateString(),
            'duration_days' => $days,
            'status' => 'active',
        ]);
    }
}
