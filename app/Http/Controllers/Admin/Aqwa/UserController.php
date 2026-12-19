<?php

namespace App\Http\Controllers\Admin\Aqwa;

use App\Http\Controllers\Controller;
use App\Models\Aqwa\AqwaMembership;
use App\Models\Aqwa\AqwaOrder;
use App\Models\Aqwa\AqwaPtPackage;
use App\Models\Aqwa\AqwaUser;
use App\Services\Aqwa\AqwaAccountService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

/**
 * Daftar SEMUA akun AQWA (bukan hanya member).
 *
 * Membedakan tiga kelompok:
 *  - Member aktif   : punya membership yang sedang berjalan
 *  - Tanpa member   : punya akun tapi belum/tidak punya membership aktif
 *  - Akun dibuat admin : akun yang dibuatkan admin, password belum di-set
 */
class UserController extends Controller
{
    public function __construct(protected AqwaAccountService $accounts) {}

    public function index(Request $request)
    {
        $search = trim((string) $request->query('q', ''));
        $filter = (string) $request->query('filter', 'semua');
        $today = now('Asia/Jakarta')->toDateString();

        $query = AqwaUser::query();

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%')
                    ->orWhere('phone', 'like', '%'.$search.'%')
                    ->orWhere('member_code', 'like', '%'.$search.'%');
            });
        }

        $query = match ($filter) {
            'member' => $query->whereHas('memberships', fn ($m) => $m
                ->where('status', 'active')
                ->whereDate('starts_at', '<=', $today)
                ->whereDate('ends_at', '>=', $today)),
            'tanpa_member' => $query->whereDoesntHave('memberships', fn ($m) => $m
                ->where('status', 'active')
                ->whereDate('starts_at', '<=', $today)
                ->whereDate('ends_at', '>=', $today)),
            'belum_password' => $query->whereNull('password_set_at'),
            'pt' => $query->whereHas('ptPackages', fn ($p) => $p
                ->whereIn('status', [AqwaPtPackage::STATUS_PENDING, AqwaPtPackage::STATUS_ACTIVE])),
            'demo' => $query->where('is_demo', true),
            default => $query,
        };

        $users = $query
            ->withCount(['orders', 'memberships'])
            ->with(['activeMembership.plan'])
            ->latest('created_at')
            ->paginate(25)
            ->withQueryString();

        $stats = [
            'semua' => AqwaUser::count(),
            'member' => AqwaUser::whereHas('memberships', fn ($m) => $m
                ->where('status', 'active')
                ->whereDate('starts_at', '<=', $today)
                ->whereDate('ends_at', '>=', $today))->count(),
            'tanpa_member' => AqwaUser::whereDoesntHave('memberships', fn ($m) => $m
                ->where('status', 'active')
                ->whereDate('starts_at', '<=', $today)
                ->whereDate('ends_at', '>=', $today))->count(),
            'belum_password' => AqwaUser::whereNull('password_set_at')->count(),
        ];

        return view('admin.aqwa.user.index', [
            'users' => $users,
            'stats' => $stats,
            'search' => $search,
            'filter' => $filter,
        ]);
    }

    public function show(int $id)
    {
        $user = AqwaUser::with([
            'memberships.plan',
            'orders.plan',
            'ptPackages.trainer',
        ])->findOrFail($id);

        $orders = AqwaOrder::where('user_id', $user->id)
            ->with('plan', 'ptPlan')
            ->latest('id')
            ->limit(20)
            ->get();

        $memberships = AqwaMembership::where('user_id', $user->id)
            ->with('plan')
            ->orderByDesc('starts_at')
            ->get();

        $ptPackages = AqwaPtPackage::where('user_id', $user->id)
            ->with('trainer', 'plan')
            ->orderByDesc('id')
            ->get();

        return view('admin.aqwa.user.show', [
            'user' => $user,
            'orders' => $orders,
            'memberships' => $memberships,
            'ptPackages' => $ptPackages,
        ]);
    }

    /**
     * Buat akun baru atas nama member (password di-set lewat email).
     */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('aq_users', 'email')],
            'phone' => ['nullable', 'string', 'max:20'],
            'gender' => ['required', 'in:ikhwan,akhwat'],
            'send_invite' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.unique' => 'Email ini sudah terdaftar.',
            'gender.required' => 'Kategori wajib dipilih.',
        ]);

        $result = $this->accounts->createByAdmin(
            $data,
            $request->boolean('send_invite', true),
            auth()->user()?->name,
        );

        $message = 'Akun '.$data['name'].' dibuat.';

        if ($result['invite_sent']) {
            $message .= ' Email berisi tautan pengaturan password sudah dikirim.';
        } else {
            $message .= ' Tautan pengaturan password GAGAL dikirim — cek menu Log Email, atau kirim ulang dari halaman detail akun.';
        }

        return back()->with($result['invite_sent'] ? 'success' : 'warning', $message);
    }

    /**
     * Kirim ulang tautan pengaturan password.
     */
    public function resendInvite(int $id)
    {
        $user = AqwaUser::findOrFail($id);

        $sent = $this->accounts->sendPasswordSetupLink($user, auth()->user()?->name);

        return back()->with(
            $sent ? 'success' : 'error',
            $sent
                ? 'Tautan pengaturan password dikirim ulang ke '.$user->email.'.'
                : 'Gagal mengirim email ke '.$user->email.'. Cek konfigurasi SMTP atau menu Log Email.',
        );
    }

    /**
     * Set password langsung oleh admin (tanpa email).
     */
    public function setPassword(Request $request, int $id)
    {
        $user = AqwaUser::findOrFail($id);

        $data = $request->validate([
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'password.required' => 'Password wajib diisi.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak cocok.',
        ]);

        $user->update([
            'password' => Hash::make($data['password']),
            'password_set_at' => now(),
        ]);

        return back()->with('success', 'Password '.$user->name.' berhasil diatur.');
    }

    public function update(Request $request, int $id)
    {
        $user = AqwaUser::findOrFail($id);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', Rule::unique('aq_users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:20'],
            'gender' => ['required', 'in:ikhwan,akhwat'],
        ]);

        $user->update($data);

        return back()->with('success', 'Data akun diperbarui.');
    }

    public function destroy(int $id)
    {
        $user = AqwaUser::findOrFail($id);

        if (AqwaOrder::where('user_id', $user->id)->exists()) {
            return back()->with('error', 'Akun ini punya riwayat pesanan, tidak bisa dihapus. Nonaktifkan saja.');
        }

        $user->delete();

        return redirect()
            ->route('admin.aqwa.user.index')
            ->with('success', 'Akun dihapus.');
    }
}
