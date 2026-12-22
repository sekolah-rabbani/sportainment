<?php

namespace App\Http\Controllers\Admin\Aqwa;

use App\Http\Controllers\Controller;
use App\Models\Aqwa\AqwaAttendance;
use App\Models\Aqwa\AqwaEmployeeLink;
use App\Models\Aqwa\AqwaMembership;
use App\Models\Aqwa\AqwaOrder;
use App\Models\Aqwa\AqwaPlan;
use App\Services\Aqwa\AqwaAttendanceService;
use App\Services\Aqwa\AqwaEmployeeService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MembershipController extends Controller
{
    public function __construct(protected AqwaAttendanceService $attendance) {}

    public function index(Request $request)
    {
        $now = $this->attendance->now();
        $today = $now->toDateString();

        $query = AqwaMembership::with('user', 'plan');

        // Filter status
        $status = $request->query('status', 'active');

        if ($status === 'active') {
            $query->where('status', 'active')
                ->whereDate('starts_at', '<=', $today)
                ->whereDate('ends_at', '>=', $today);
        } elseif ($status === 'expired') {
            $query->where(function ($q) use ($today) {
                $q->whereDate('ends_at', '<', $today)
                    ->orWhere('status', 'expired');
            });
        } elseif ($status === 'upcoming') {
            $query->where('status', 'active')->whereDate('starts_at', '>', $today);
        } elseif ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($request->filled('q')) {
            $q = trim((string) $request->query('q'));
            $query->where(function ($sub) use ($q) {
                $sub->where('member_code', 'like', "%{$q}%")
                    ->orWhereHas('user', function ($u) use ($q) {
                        $u->where('name', 'like', "%{$q}%")
                            ->orWhere('email', 'like', "%{$q}%")
                            ->orWhere('phone', 'like', "%{$q}%");
                    });
            });
        }

        if ($request->filled('plan')) {
            $query->where('plan_id', (int) $request->query('plan'));
        }

        $memberships = $query->orderByDesc('ends_at')->paginate(20)->withQueryString();

        $hitung = [
            'active' => AqwaMembership::where('status', 'active')
                ->whereDate('starts_at', '<=', $today)
                ->whereDate('ends_at', '>=', $today)
                ->count(),
            'expired' => AqwaMembership::where(function ($q) use ($today) {
                $q->whereDate('ends_at', '<', $today)->orWhere('status', 'expired');
            })->count(),
            'upcoming' => AqwaMembership::where('status', 'active')->whereDate('starts_at', '>', $today)->count(),
            'all' => AqwaMembership::count(),
        ];

        $plans = AqwaPlan::orderBy('sort_order')->get();

        // Metode bayar untuk pembuatan membership manual. KPK tetap boleh
        // karena KPK memang jalur khusus membership 1 bulan.
        $methods = \App\Models\Aqwa\AqwaPaymentMethod::query()
            ->where('is_available', true)
            ->orderBy('sort_order')
            ->get();

        return view('admin.aqwa.membership.index', compact(
            'memberships',
            'hitung',
            'plans',
            'methods',
            'status',
            'now'
        ));
    }

    /**
     * Buat membership manual untuk member yang belum punya membership.
     *
     * Dipakai kalau member membayar tunai/offline atau datanya berasal dari
     * jalur lama. Order lunas dibuat otomatis supaya membership punya jejak
     * transaksi dan ikut masuk rekap penerimaan.
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:aq_users,id'],
            'plan_id' => ['required', 'integer', 'exists:aq_mst_plans,id'],
            'paid_date' => ['required', 'date'],
            'payment_method' => ['nullable', 'string', 'max:40'],
            'note' => ['nullable', 'string', 'max:500'],
        ], [
            'user_id.required' => 'Pilih member dulu.',
            'user_id.exists' => 'Member tidak ditemukan.',
            'plan_id.required' => 'Pilih paket membership.',
            'plan_id.exists' => 'Paket membership tidak ditemukan.',
            'paid_date.required' => 'Tanggal pembayaran wajib diisi.',
        ]);

        $user = \App\Models\Aqwa\AqwaUser::findOrFail($data['user_id']);
        $plan = AqwaPlan::findOrFail($data['plan_id']);

        if ($plan->is_visit) {
            return back()->withInput()->with('error',
                'Paket visit tidak bisa dipakai untuk membership. Pakai paket membership.');
        }

        // Satu member hanya boleh punya satu membership berjalan.
        $aktif = AqwaMembership::where('user_id', $user->id)
            ->where('status', 'active')
            ->whereDate('ends_at', '>=', now('Asia/Jakarta')->toDateString())
            ->first();

        if ($aktif) {
            return back()->withInput()->with('error',
                $user->name.' masih punya membership aktif sampai '
                .$aktif->ends_at->format('d M Y').'. Pakai menu perpanjang di detail membership.');
        }

        $methodCode = ($data['payment_method'] ?? null) ?: 'cash';
        $method = \App\Models\Aqwa\AqwaPaymentMethod::where('code', $methodCode)->first();

        if (! $method) {
            return back()->withInput()->with('error',
                'Metode pembayaran "'.$methodCode.'" tidak dikenal.');
        }

        if (! $method->is_available) {
            return back()->withInput()->with('error',
                'Metode pembayaran "'.$method->name.'" sedang tidak tersedia.');
        }

        // KPK hanya untuk paket 1 bulan dan wajib terhubung NIK yang disetujui.
        if ($method->code === 'kpk') {
            if ((int) $plan->duration_months !== 1) {
                return back()->withInput()->with('error', 'KPK hanya berlaku untuk paket 1 Bulan.');
            }

            $link = AqwaEmployeeLink::where('user_id', $user->id)->first();

            if (! $link) {
                return back()->withInput()->with('error',
                    'Akun ini belum terhubung ke NIK karyawan, jadi tidak bisa memakai KPK.');
            }

            if (! $link->isApproved()) {
                return back()->withInput()->with('error',
                    'Relasi NIK akun ini berstatus "'.$link->statusLabel()
                    .'". Setujui dulu di menu Karyawan & KPK.');
            }
        }

        $adminName = auth()->user()?->name ?? 'Admin';
        $paidAt = Carbon::parse($data['paid_date'], 'Asia/Jakarta')->startOfDay();
        $days = (int) $plan->duration_days;
        $amount = (int) $plan->effective_price;

        // Nomor member permanen: pakai yang sudah ada, atau buat baru sekali.
        $memberCode = $user->permanentMemberCode();

        if (! $memberCode) {
            $memberCode = \App\Support\MemberCode::generate($user->gender, $paidAt);
            $user->update(['member_code' => $memberCode]);
        }

        $membership = DB::transaction(function () use ($user, $plan, $paidAt, $days, $amount, $method, $adminName, $memberCode, $data) {
            $order = AqwaOrder::create([
                'reference' => 'AQW-MNL-'.$paidAt->format('ymd').'-'.strtoupper(Str::random(6)),
                'user_id' => $user->id,
                'plan_id' => $plan->id,
                'amount' => $amount,
                'base_amount' => $amount,
                'discount' => 0,
                'unique_code' => null,
                'fee' => 0,
                'total' => $amount,
                'paid_total' => $amount,
                'payment_status' => 'paid',
                'status' => 'paid',
                'payment_type' => $method->type === 'cash' ? 'cash' : 'manual',
                'payment_method' => $method->code,
                'paid_at' => $paidAt,
                'verified_at' => now('Asia/Jakarta'),
                'verified_by_name' => $adminName,
                'admin_note' => $data['note'] ?? 'Membership dibuat manual oleh admin',
                'meta' => ['created_by_admin' => true, 'manual_membership' => true],
            ]);

            return AqwaMembership::create([
                'user_id' => $user->id,
                'plan_id' => $plan->id,
                'order_id' => $order->id,
                'member_code' => $memberCode,
                'starts_at' => $paidAt->toDateString(),
                'ends_at' => $paidAt->copy()->addDays($days - 1)->toDateString(),
                'duration_days' => $days,
                'status' => 'active',
                'source' => 'admin',
                'created_by' => auth()->user()?->email,
            ]);
        });

        app(\App\Services\Aqwa\AqwaAdminNotifier::class)->membershipActivated($membership, $data['note'] ?? null);

        return redirect()
            ->route('admin.aqwa.membership.show', $membership->id)
            ->with('success', 'Membership '.$plan->name.' untuk '.$user->name.' berhasil dibuat.');
    }

    public function show(int $id)
    {
        $membership = AqwaMembership::with('user', 'plan', 'order')->findOrFail($id);

        $riwayat = AqwaAttendance::query()
            ->where('user_id', $membership->user_id)
            ->orderByDesc('date')
            ->orderByDesc('checked_in_at')
            ->limit(20)
            ->get();

        $semuaMembership = AqwaMembership::with('plan')
            ->where('user_id', $membership->user_id)
            ->orderByDesc('starts_at')
            ->get();

        $plans = AqwaPlan::where('is_active', true)->orderBy('sort_order')->get();

        // Data karyawan kalau akun ini terhubung ke NIK.
        $employeeLink = AqwaEmployeeLink::where('user_id', $membership->user_id)->first();
        $employee = $employeeLink
            ? (app(AqwaEmployeeService::class)->byNiks([$employeeLink->nik])[$employeeLink->nik] ?? null)
            : null;

        // Paket 1 bulan (satu-satunya yang boleh KPK).
        $monthlyPlan = $plans->first(fn ($p) => ! $p->is_visit && (int) $p->duration_months === 1);

        // Metode pembayaran yang bisa dipilih admin, dikelompokkan supaya
        // admin bisa memilih bank spesifik (BCA Syariah, BSI, dst).
        $paymentMethods = \App\Models\Aqwa\AqwaPaymentMethod::query()
            ->where('is_visible', true)
            ->orderBy('sort_order')
            ->get()
            ->map(fn ($m) => [
                'code' => $m->code,
                'name' => $m->name,
                'type' => $m->type,
                'type_label' => $m->type_label,
                'is_available' => (bool) $m->is_available,
            ])
            ->values();

        // Apakah perpanjangan berikutnya masih dalam 1 bulan ke depan?
        // KPK hanya relevan untuk tagihan bulanan, bukan paket panjang.
        $nextStart = $semuaMembership
            ->where('status', '!=', 'cancelled')
            ->max('ends_at');
        $nextStart = $nextStart
            ? \Carbon\Carbon::parse($nextStart, 'Asia/Jakarta')->startOfDay()->addDay()
            : $this->attendance->now()->startOfDay();

        $kpkEligible = $employeeLink
            && $employeeLink->isApproved()
            && $monthlyPlan !== null
            && $nextStart->lte($this->attendance->now()->startOfDay()->addMonth());

        return view('admin.aqwa.membership.show', compact(
            'membership',
            'riwayat',
            'semuaMembership',
            'plans',
            'employeeLink',
            'employee',
            'monthlyPlan',
            'nextStart',
            'kpkEligible',
            'paymentMethods'
        ));
    }

    /**
     * Buat pesanan perpanjangan (termasuk KPK) untuk seorang member.
     *
     * Pesanan dibuat berstatus belum dibayar supaya MEMBER bisa melihat dan
     * menyelesaikan pembayaran di akunnya. Membership baru aktif setelah
     * pembayaran diverifikasi.
     */
    public function renew(Request $request, int $id)
    {
        $membership = AqwaMembership::with('user')->findOrFail($id);

        $data = $request->validate([
            'plan_id' => ['required', 'integer', 'exists:aq_mst_plans,id'],
            'method' => ['required', 'string', 'max:40'],
            'note' => ['nullable', 'string', 'max:500'],
            'activate_now' => ['nullable', 'boolean'],
        ], [
            'plan_id.required' => 'Pilih paket perpanjangan.',
            'method.required' => 'Pilih metode pembayaran.',
        ]);

        $plan = AqwaPlan::findOrFail($data['plan_id']);
        $user = $membership->user;

        if (! $user) {
            return back()->with('error', 'Member untuk membership ini tidak ditemukan.');
        }

        // Metode harus salah satu yang tersedia di database (kpk / cash /
        // bca_syariah / bsi / qris_static / ...). Ini supaya metode yang
        // tercatat sama persis dengan pilihan admin.
        $method = \App\Models\Aqwa\AqwaPaymentMethod::where('code', $data['method'])->first();

        if (! $method) {
            return back()->with('error', 'Metode pembayaran "'.$data['method'].'" tidak dikenal.');
        }

        $result = app(\App\Services\Aqwa\AqwaRenewalService::class)
            ->createOrder($user, $plan, $method->code, $data['note'] ?? null);

        if (! $result['ok']) {
            return back()->with('error', $result['message']);
        }

        $order = $result['order'];

        // Email ke member: perpanjangan sudah dibuat, silakan bayar.
        app(\App\Services\Aqwa\AqwaAdminNotifier::class)->renewalCreated($order);

        // Admin boleh langsung mengaktifkan (mis. KPK sudah disetujui HCD).
        if ($request->boolean('activate_now')) {
            $activate = app(\App\Services\Aqwa\AqwaRenewalService::class)
                ->activate($order, null, auth()->user()?->email);

            if ($activate['ok'] && isset($activate['membership'])) {
                app(\App\Services\Aqwa\AqwaAdminNotifier::class)
                    ->membershipActivated($activate['membership'], $data['note'] ?? null);
            }

            return back()->with(
                $activate['ok'] ? 'success' : 'error',
                $activate['message']
            );
        }

        return back()->with('success', $result['message']);
    }

    /**
     * Perpanjang membership.
     *
     * Aturan:
     *  - Nomor member SELALU memakai kode permanen milik user (tidak pernah
     *    membuat kode baru), supaya ID member tidak berubah selamanya.
     *  - Tanggal tidak boleh beririsan dengan membership lain milik user yang
     *    sama. Kalau beririsan, perpanjangan ditolak.
     *  - mode 'stack' = mulai setelah membership terakhir habis.
     *    mode 'now'   = mulai hari ini (hanya kalau tidak beririsan).
     */
    public function extend(Request $request, int $id)
    {
        $membership = AqwaMembership::with('user')->findOrFail($id);

        $data = $request->validate([
            'plan_id' => ['required', 'integer', 'exists:aq_mst_plans,id'],
            'mode' => ['required', 'in:stack,now'],
        ], [
            'plan_id.required' => 'Pilih paket untuk perpanjangan.',
            'mode.required' => 'Pilih cara perpanjangan.',
        ]);

        $plan = AqwaPlan::findOrFail($data['plan_id']);

        if ($plan->is_visit) {
            return back()->with('error', 'Paket visit tidak bisa dipakai untuk perpanjangan membership.');
        }

        $days = $plan->duration_days;
        $today = $this->attendance->now()->startOfDay();

        // Titik akhir membership terjauh milik user ini (selain yang dibatalkan).
        $lastEnd = AqwaMembership::where('user_id', $membership->user_id)
            ->where('status', '!=', 'cancelled')
            ->max('ends_at');

        $lastEnd = $lastEnd ? \Carbon\Carbon::parse($lastEnd, 'Asia/Jakarta')->startOfDay() : null;

        if ($data['mode'] === 'stack') {
            // Selalu menempel setelah membership terjauh, supaya tidak pernah
            // beririsan walau admin memilih baris yang bukan yang terakhir.
            $start = $lastEnd && $lastEnd->gte($today)
                ? $lastEnd->copy()->addDay()
                : $today->copy();
        } else {
            $start = $today->copy();
        }

        $end = $start->copy()->addDays($days - 1);

        // Tolak kalau beririsan dengan membership lain.
        $bentrok = AqwaMembership::where('user_id', $membership->user_id)
            ->where('status', '!=', 'cancelled')
            ->whereDate('starts_at', '<=', $end->toDateString())
            ->whereDate('ends_at', '>=', $start->toDateString())
            ->first();

        if ($bentrok) {
            return back()->with('error', 'Tidak bisa: periode '.$start->format('d M Y')
                .' – '.$end->format('d M Y').' beririsan dengan membership '
                .$bentrok->member_code.' ('.$bentrok->starts_at->format('d M Y')
                .' – '.$bentrok->ends_at->format('d M Y').'). '
                .'Pakai mode "Setelah membership terakhir" atau ubah tanggalnya.');
        }

        // Nomor member permanen: jangan pernah membuat kode baru di sini.
        $memberCode = $membership->user?->permanentMemberCode() ?? $membership->member_code;

        $adminName = auth()->user()?->name ?? 'Admin';
        $amount = (int) $plan->effective_price;

        // Perpanjangan langsung oleh admin tetap dicatat sebagai order lunas
        // supaya punya jejak transaksi dan ikut masuk rekap penerimaan.
        $baru = DB::transaction(function () use ($membership, $plan, $memberCode, $start, $end, $days, $amount, $adminName) {
            $order = AqwaOrder::create([
                'reference' => 'AQW-EXT-'.$start->format('ymd').'-'.strtoupper(Str::random(6)),
                'user_id' => $membership->user_id,
                'plan_id' => $plan->id,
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
                'payment_method' => 'cash',
                'paid_at' => now('Asia/Jakarta'),
                'verified_at' => now('Asia/Jakarta'),
                'verified_by_name' => $adminName,
                'admin_note' => 'Perpanjangan membership langsung oleh admin ('
                    .$start->format('d M Y').' - '.$end->format('d M Y').')',
                'meta' => ['created_by_admin' => true, 'extension' => true],
            ]);

            return AqwaMembership::create([
                'user_id' => $membership->user_id,
                'plan_id' => $plan->id,
                'order_id' => $order->id,
                'member_code' => $memberCode,
                'starts_at' => $start->toDateString(),
                'ends_at' => $end->toDateString(),
                'duration_days' => $days,
                'status' => 'active',
                'source' => 'admin',
                'created_by' => auth()->user()?->email,
            ]);
        });

        // Email ke member: masa aktif sudah ditambah.
        if ($baru) {
            app(\App\Services\Aqwa\AqwaAdminNotifier::class)->membershipActivated($baru);
        }

        return back()->with('success', 'Membership diperpanjang: '.$plan->name
            .' ('.$start->format('d M Y').' – '.$end->format('d M Y').').'
            .' Nomor member tetap '.$memberCode.'.');
    }

    public function updateStatus(Request $request, int $id)
    {
        $membership = AqwaMembership::findOrFail($id);

        $data = $request->validate([
            'status' => ['required', 'in:pending,active,expired,cancelled'],
        ]);

        $oldStatus = (string) $membership->status;

        $membership->update(['status' => $data['status']]);

        // Email ke member: status membership berubah.
        if ($oldStatus !== $data['status']) {
            app(\App\Services\Aqwa\AqwaAdminNotifier::class)
                ->membershipStatusChanged($membership->fresh(), $oldStatus);
        }

        return back()->with('success', 'Status membership diubah menjadi '.$membership->status_label.'.');
    }
}
