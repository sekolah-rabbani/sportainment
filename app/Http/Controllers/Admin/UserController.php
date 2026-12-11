<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $cari = $request->query('q');
        $filter = $request->query('filter', 'semua');

        $user = User::query()
            ->when($cari, fn ($q) => $q->where(function ($sub) use ($cari) {
                $sub->where('name', 'like', '%'.$cari.'%')
                    ->orWhere('email', 'like', '%'.$cari.'%')
                    ->orWhere('no_hp', 'like', '%'.$cari.'%');
            }))
            ->when($filter === 'admin', fn ($q) => $q->where('is_admin', 1))
            ->when($filter === 'pelanggan', fn ($q) => $q->where('is_admin', 0))
            ->when($filter === 'belum_verifikasi', fn ($q) => $q->where('is_verified', 0))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $hitung = [
            'semua' => User::count(),
            'admin' => User::where('is_admin', 1)->count(),
            'pelanggan' => User::where('is_admin', 0)->count(),
            'belum_verifikasi' => User::where('is_verified', 0)->count(),
        ];

        return view('admin.user.index', compact('user', 'cari', 'filter', 'hitung'));
    }

    public function show(int $id)
    {
        $user = User::findOrFail($id);

        $order = Order::where('id_user', $user->id)
            ->latest('created_at')
            ->limit(10)
            ->get();

        $statistik = [
            'total_booking' => Order::where('id_user', $user->id)->count(),
            'total_belanja' => (int) Order::where('id_user', $user->id)
                ->where('status_approval', 2)
                ->sum(\Illuminate\Support\Facades\DB::raw('total_harga - diskon')),
            'booking_terakhir' => Order::where('id_user', $user->id)->max('created_at'),
        ];

        return view('admin.user.show', compact('user', 'order', 'statistik'));
    }

    public function update(Request $request, int $id)
    {
        $user = User::findOrFail($id);

        $data = $request->validate([
            'name' => 'required|string|max:150',
            'email' => 'required|email|max:150|unique:users,email,'.$id,
            'no_hp' => 'nullable|string|max:20',
            'asal_instansi' => 'nullable|string|max:150',
            'is_admin' => 'required|in:0,1',
            'is_verified' => 'required|in:0,1',
        ]);

        $user->update($data);

        return back()->with('success', 'Data pengguna diperbarui.');
    }

    public function toggleAdmin(int $id)
    {
        $user = User::findOrFail($id);

        if ($user->id === auth()->id()) {
            return back()->with('error', 'Tidak bisa mengubah status admin akun sendiri.');
        }

        $user->update(['is_admin' => (int) $user->is_admin === 1 ? 0 : 1]);

        return back()->with('success', 'Hak akses '.$user->name.' diperbarui.');
    }

    public function verifikasi(int $id)
    {
        $user = User::findOrFail($id);
        $user->update(['is_verified' => 1, 'verification_code' => null]);

        return back()->with('success', 'Akun '.$user->name.' diverifikasi.');
    }

    public function resetPassword(Request $request, int $id)
    {
        $request->validate(['password' => 'required|string|min:6']);

        User::findOrFail($id)->update(['password' => Hash::make($request->password)]);

        return back()->with('success', 'Password pengguna direset.');
    }

    public function destroy(int $id)
    {
        $user = User::findOrFail($id);

        if ($user->id === auth()->id()) {
            return back()->with('error', 'Tidak bisa menghapus akun sendiri.');
        }

        if (Order::where('id_user', $user->id)->exists()) {
            return back()->with('error', 'Pengguna masih punya riwayat booking. Nonaktifkan akses admin saja.');
        }

        $user->delete();

        return redirect()->route('admin.user.index')->with('success', 'Pengguna dihapus.');
    }
}
