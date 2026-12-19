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

        // Default: tampilkan yang belum bayar, karena itu yang perlu ditindak.
        $status = $request->query('status', 'unpaid');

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

        $menungguVerifikasi = AqwaOrder::needsAdminAction()->count();

        return view('admin.aqwa.order.index', compact(
            'orders',
            'hitung',
            'status',
            'menungguVerifikasi'
        ));
    }

    public function show(int $id)
    {
        $order = AqwaOrder::with('user', 'plan', 'memberships', 'attendances', 'orderPayments')->findOrFail($id);

        // Pilihan metode pembayaran untuk form verifikasi bertahap.
        $methodOptions = \App\Models\Aqwa\AqwaPaymentMethod::query()
            ->where('is_visible', true)
            ->orderBy('sort_order')
            ->get()
            ->map(fn ($m) => [
                'code' => $m->code,
                'label' => $m->name.' ('.$m->type_label.')',
            ])
            ->values();

        return view('admin.aqwa.order.show', compact('order', 'methodOptions'));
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
     * Verifikasi pembayaran (bisa bertahap / split).
     *
     * Admin bisa mencatat beberapa baris pembayaran sekaligus, mis.
     * Rp200.000 tunai + Rp350.000 transfer. Setiap baris punya metode,
     * nominal, dan tanggal sendiri.
     *
     * Membership hanya diaktifkan kalau admin mencentang "aktifkan sekarang"
     * ATAU total sudah lunas. Kalau masih sebagian dan tidak dicentang,
     * pesanan tetap berstatus belum lunas dan sisa tagihan bisa dicicil lagi.
     */
    public function verify(Request $request, int $id)
    {
        $order = AqwaOrder::with('plan', 'user', 'orderPayments')->findOrFail($id);

        if ($order->status === 'paid' && $order->payment_status === 'paid') {
            return back()->with('warning', 'Pesanan ini sudah lunas.');
        }

        // KPK: relasi NIK harus disetujui admin dulu. Ini mencegah pembayaran
        // KPK diverifikasi untuk akun yang belum jelas hubungannya.
        if ($order->is_kpk) {
            $link = \App\Models\Aqwa\AqwaEmployeeLink::where('user_id', $order->user_id)
                ->where('nik', $order->employee_nik)
                ->first();

            if (! $link) {
                return back()->with('error', 'Relasi NIK '.$order->employee_nik
                    .' untuk akun ini tidak ditemukan. Setujui relasinya dulu di menu Karyawan & KPK.');
            }

            if (! $link->isApproved()) {
                return back()->with('error', 'Relasi NIK '.$order->employee_nik.' masih berstatus "'
                    .$link->statusLabel().'". Setujui dulu di menu Karyawan & KPK sebelum memverifikasi pembayaran KPK.');
            }
        }

        $data = $request->validate([
            'payments' => ['required', 'array', 'min:1'],
            'payments.*.method_code' => ['nullable', 'string', 'max:40'],
            'payments.*.amount' => ['required', 'integer', 'min:1'],
            'payments.*.paid_at' => ['nullable', 'date'],
            'payments.*.note' => ['nullable', 'string', 'max:255'],
            'activate_now' => ['nullable', 'boolean'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'payments.required' => 'Isi minimal satu baris pembayaran.',
            'payments.*.amount.required' => 'Nominal tiap baris wajib diisi.',
            'payments.*.amount.min' => 'Nominal harus lebih dari nol.',
            'payments.*.paid_at.date' => 'Tanggal pembayaran tidak valid.',
        ]);

        $now = $this->attendance->now();
        $adminName = auth()->user()->name ?? 'Admin';

        // Metode pembayaran yang tersedia, untuk snapshot nama.
        $methods = \App\Models\Aqwa\AqwaPaymentMethod::query()
            ->get()
            ->keyBy('code');

        $rows = [];

        foreach ($data['payments'] as $row) {
            $code = $row['method_code'] ?? null;
            $method = $code ? $methods->get($code) : null;

            $rows[] = [
                'method_code' => $code,
                'method_name' => $method?->name,
                'payment_type' => $method?->type ?? ($order->payment_type ?: 'manual'),
                'amount' => (int) $row['amount'],
                'paid_at' => isset($row['paid_at'])
                    ? \Carbon\Carbon::parse($row['paid_at'], 'Asia/Jakarta')->toDateString()
                    : $now->copy()->toDateString(),
                'note' => $row['note'] ?? null,
            ];
        }

        $newTotal = array_sum(array_column($rows, 'amount'));
        $paidBefore = (int) $order->paid_total;
        $paidAfter = $paidBefore + $newTotal;
        $grandTotal = (int) $order->total;

        $isFullyPaid = $paidAfter >= $grandTotal;
        $activateNow = $request->boolean('activate_now') || $isFullyPaid;

        // Tanggal patokan membership: tanggal pembayaran paling awal.
        $paymentDate = collect($rows)->min('paid_at');
        $paymentDate = \Carbon\Carbon::parse($paymentDate, 'Asia/Jakarta')->startOfDay();

        $paymentStatus = match (true) {
            $paidAfter > $grandTotal => 'overpaid',
            $paidAfter === $grandTotal => 'paid',
            $paidAfter > 0 => 'partial',
            default => 'unpaid',
        };

        DB::transaction(function () use ($order, $rows, $now, $adminName, $data, $paidAfter, $paymentStatus, $paymentDate, $activateNow, $isFullyPaid) {
            // Simpan tiap baris pembayaran.
            foreach ($rows as $row) {
                $order->orderPayments()->create([
                    'method_code' => $row['method_code'],
                    'method_name' => $row['method_name'],
                    'payment_type' => $row['payment_type'],
                    'amount' => $row['amount'],
                    'paid_at' => $row['paid_at'],
                    'received_by_name' => $adminName,
                    'note' => $row['note'],
                    'status' => 'paid',
                ]);
            }

            $update = [
                'paid_total' => $paidAfter,
                'payment_status' => $paymentStatus,
                'paid_amount' => $paidAfter,
                'payment_date' => $paymentDate->toDateString(),
                'verified_at' => $now,
                'verified_by' => auth()->id(),
                'verified_by_name' => $adminName,
                'admin_note' => $data['note'] ?? $order->admin_note,
            ];

            // Status pesanan jadi lunas hanya kalau memang sudah cukup
            // atau admin memutuskan mengaktifkan sekarang.
            if ($activateNow) {
                $update['status'] = 'paid';
                $update['paid_at'] = $paymentDate;
            }

            $order->update($update);

            if ($activateNow) {
                if ($order->plan && ! $order->plan->is_visit && ! $order->plan->is_pt) {
                    $this->activateMembership($order, $paymentDate);
                }

                // Paket Personal Trainer (kalau order menyertakan PT).
                if ($order->has_pt) {
                    app(\App\Services\Aqwa\AqwaPtService::class)->createFromOrder($order, $paymentDate);
                }

                // Order PT saja tidak menerbitkan dokumen membership.
                if (! $order->is_pt_only) {
                    app(\App\Services\Aqwa\AqwaMemberDocumentService::class)->recordForOrder($order, $paymentDate);
                }
            }
        });

        $order->refresh()->load('orderPayments');

        // Voucher referral untuk pengajak (kalau order ini dari kode referral).
        try {
            app(\App\Services\Aqwa\AqwaReferralService::class)->reward($order);
        } catch (\Throwable $e) {
            \Log::warning('Reward referral gagal', ['order' => $order->id, 'error' => $e->getMessage()]);
        }

        // Ringkasan pesan.
        $message = $activateNow
            ? 'Pembayaran dicatat dan pesanan diaktifkan. '
            : 'Pembayaran dicatat. ';

        $message .= 'Diterima Rp '.number_format($newTotal, 0, ',', '.')
            .' dari total Rp '.number_format($grandTotal, 0, ',', '.').'.';

        if ($order->outstanding > 0) {
            $message .= ' Sisa Rp '.number_format($order->outstanding, 0, ',', '.').'.';
        } elseif ($order->overpaid > 0) {
            $message .= ' Kelebihan Rp '.number_format($order->overpaid, 0, ',', '.').' (dicatat, tidak dikembalikan otomatis).';
        }

        // Info ke grup admin Telegram (tidak pernah menggagalkan verifikasi).
        try {
            $membership = $order->memberships()->latest('id')->first();

            $lines = [
                '<b>✅ Pembayaran dicatat (admin)</b>',
                '',
                '<b>Referensi</b>: '.e((string) $order->reference),
                '<b>Member</b>: '.e((string) $order->user?->name),
                '<b>Paket</b>: '.e((string) $order->plan?->name),
                '',
                '<b>Rincian</b>',
            ];

            foreach ($rows as $row) {
                $lines[] = '• '.e((string) ($row['method_name'] ?? $row['payment_type']))
                    .': Rp'.number_format($row['amount'], 0, ',', '.');
            }

            $lines[] = '';
            $lines[] = '<b>Total dibayar</b>: Rp'.number_format($order->paid_total, 0, ',', '.')
                .' / Rp'.number_format($grandTotal, 0, ',', '.');

            if ($order->outstanding > 0) {
                $lines[] = '<b>Sisa</b>: Rp'.number_format($order->outstanding, 0, ',', '.');
            }

            if ($membership) {
                $lines[] = '<b>Kode member</b>: '.e((string) $membership->member_code);
            }

            $lines[] = '<b>Oleh</b>: '.e($adminName);
            $lines[] = '';
            $lines[] = '<i>'.now('Asia/Jakarta')->translatedFormat('d F Y, H:i').' WIB</i>';

            app(\App\Services\Aqwa\AqwaTelegramService::class)->toAdmin(implode("\n", $lines), 'order.paid');
        } catch (\Throwable $e) {
            \Log::warning('Telegram verifikasi gagal', ['error' => $e->getMessage()]);
        }

        // Email ke member: pembayaran sudah diverifikasi.
        app(\App\Services\Aqwa\AqwaAdminNotifier::class)
            ->paymentVerified($order, $order->memberships()->latest('id')->first());

        return back()->with('success', $message);
    }

    /**
     * Hapus satu baris pembayaran (mis. salah input) lalu hitung ulang.
     */
    public function deletePayment(int $id, int $paymentId)
    {
        $order = AqwaOrder::findOrFail($id);
        $payment = $order->orderPayments()->findOrFail($paymentId);

        DB::transaction(function () use ($order, $payment) {
            $payment->delete();

            $paid = (int) $order->orderPayments()->where('status', 'paid')->sum('amount');
            $total = (int) $order->total;

            $status = match (true) {
                $paid > $total => 'overpaid',
                $paid === $total => 'paid',
                $paid > 0 => 'partial',
                default => 'unpaid',
            };

            $order->update([
                'paid_total' => $paid,
                'paid_amount' => $paid,
                'payment_status' => $status,
            ]);
        });

        return back()->with('success', 'Baris pembayaran dihapus dan total dihitung ulang.');
    }

    /**
     * Batalkan verifikasi pembayaran (mis. admin salah verifikasi).
     *
     * Yang dilakukan:
     *  - semua baris pembayaran ditandai void (tidak dihapus, jejak tetap ada)
     *  - membership yang terlanjur aktif dibatalkan
     *  - dokumen transaksi dihapus supaya tidak ada dokumen untuk pesanan batal
     *  - pesanan kembali ke belum dibayar
     *
     * Ditolak kalau member sudah pernah check-in memakai pesanan ini, karena
     * kunjungannya sudah terpakai.
     */
    public function cancelPayment(Request $request, int $id)
    {
        $order = AqwaOrder::with('plan', 'user', 'orderPayments')->findOrFail($id);

        $data = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ], [
            'reason.required' => 'Alasan pembatalan wajib diisi.',
        ]);

        if ($order->status !== 'paid' && $order->paid_total <= 0) {
            return back()->with('error', 'Pesanan ini belum punya pembayaran yang bisa dibatalkan.');
        }

        // Jangan batalkan kalau member sudah memakai pesanan ini untuk masuk.
        $sudahCheckin = \App\Models\Aqwa\AqwaAttendance::where('order_id', $order->id)->exists();

        if ($sudahCheckin) {
            return back()->with(
                'error',
                'Tidak bisa dibatalkan: member sudah check-in memakai pesanan ini. '
                .'Batalkan lewat penyesuaian manual bila memang perlu.'
            );
        }

        $adminName = auth()->user()->name ?? 'Admin';
        $now = $this->attendance->now();

        DB::transaction(function () use ($order, $data, $adminName, $now) {
            // 1. Void semua baris pembayaran (jejak tetap tersimpan).
            $order->orderPayments()->where('status', '!=', 'void')->update(['status' => 'void']);

            // 2. Batalkan membership yang lahir dari pesanan ini.
            \App\Models\Aqwa\AqwaMembership::where('order_id', $order->id)
                ->update(['status' => 'cancelled']);

            // 3. Hapus dokumen transaksi pesanan ini.
            \App\Models\Aqwa\AqwaMemberDocument::where('order_id', $order->id)->delete();

            // 4. Kembalikan pesanan ke belum dibayar.
            $order->update([
                'status' => 'unpaid',
                'payment_status' => 'unpaid',
                'paid_total' => 0,
                'paid_amount' => null,
                'paid_at' => null,
                'payment_date' => null,
                'verified_at' => null,
                'verified_by' => null,
                'verified_by_name' => null,
                'cancelled_at' => $now,
                'cancelled_by_name' => $adminName,
                'cancel_reason' => $data['reason'],
            ]);
        });

        $order->refresh();

        // Info ke grup admin Telegram.
        try {
            app(\App\Services\Aqwa\AqwaTelegramService::class)->toAdmin(implode("\n", [
                '<b>↩️ Pembayaran dibatalkan</b>',
                '',
                '<b>Referensi</b>: '.e((string) $order->reference),
                '<b>Member</b>: '.e((string) $order->user?->name),
                '<b>Paket</b>: '.e((string) $order->plan?->name),
                '<b>Alasan</b>: '.e((string) $data['reason']),
                '<b>Oleh</b>: '.e($adminName),
                '',
                '<i>'.now('Asia/Jakarta')->translatedFormat('d F Y, H:i').' WIB</i>',
            ]), 'order.cancelled');
        } catch (\Throwable $e) {
            \Log::warning('Telegram pembatalan gagal', ['error' => $e->getMessage()]);
        }

        // Email ke member: pembayaran dibatalkan.
        app(\App\Services\Aqwa\AqwaAdminNotifier::class)
            ->paymentCancelled($order, $data['reason']);

        return back()->with(
            'success',
            'Pembayaran dibatalkan. Pesanan kembali ke belum dibayar dan membership yang terlanjur aktif sudah dibatalkan.'
        );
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
            'verified_by' => auth()->id(),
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

        // Email ke member: pesanan ditolak.
        app(\App\Services\Aqwa\AqwaAdminNotifier::class)
            ->orderRejected($order, $data['note']);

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
