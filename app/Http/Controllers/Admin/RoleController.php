<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Manajemen role (user group) & penugasan user.
 *
 * Hanya bisa diakses pemegang izin system.users (superadmin).
 */
class RoleController extends Controller
{
    public function index()
    {
        $roles = Role::withCount('users')->orderBy('sort_order')->orderBy('id')->get();

        $permissions = Permission::orderBy('sort_order')->orderBy('id')->get()
            ->groupBy('group');

        $admins = User::with('role')
            ->where(function ($q) {
                $q->whereNotNull('role_id')->orWhere('is_admin', 1);
            })
            ->orderBy('name')
            ->get();

        return view('admin.roles.index', compact('roles', 'permissions', 'admins'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'code' => ['nullable', 'string', 'max:40', 'alpha_dash', 'unique:roles,code'],
            'description' => ['nullable', 'string', 'max:255'],
        ], [
            'name.required' => 'Nama role wajib diisi.',
            'code.unique' => 'Kode role sudah dipakai.',
            'code.alpha_dash' => 'Kode hanya boleh huruf, angka, strip, dan garis bawah.',
        ]);

        $code = $data['code'] ?: Str::slug($data['name'], '_');

        // Pastikan unik kalau hasil slug bentrok.
        $base = $code;
        $i = 1;
        while (Role::where('code', $code)->exists()) {
            $code = $base.'_'.$i;
            $i++;
        }

        $role = Role::create([
            'code' => $code,
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'is_system' => false,
            'sort_order' => (int) Role::max('sort_order') + 1,
        ]);

        return back()->with('success', 'Role "'.$role->name.'" dibuat. Atur izinnya di bawah.');
    }

    public function update(Request $request, int $id)
    {
        $role = Role::findOrFail($id);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
        ], [
            'name.required' => 'Nama role wajib diisi.',
        ]);

        $role->update([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
        ]);

        return back()->with('success', 'Role diperbarui.');
    }

    public function destroy(int $id)
    {
        $role = Role::findOrFail($id);

        if ($role->is_system) {
            return back()->with('error', 'Role bawaan tidak bisa dihapus.');
        }

        if ($role->users()->exists()) {
            return back()->with('error', 'Role masih dipakai user. Pindahkan user dulu.');
        }

        $role->delete();

        return back()->with('success', 'Role dihapus.');
    }

    /**
     * Simpan daftar izin milik role.
     */
    public function updatePermissions(Request $request, int $id)
    {
        $role = Role::findOrFail($id);

        if ($role->is_superadmin) {
            return back()->with('error', 'Superadmin selalu punya semua izin.');
        }

        $codes = (array) $request->input('permissions', []);

        $ids = Permission::whereIn('code', $codes)->pluck('id');

        $role->permissions()->sync($ids);

        return back()->with('success', 'Izin role "'.$role->name.'" disimpan.');
    }

    /**
     * Tugaskan role ke user.
     */
    public function assign(Request $request)
    {
        $data = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
            'role_id' => ['nullable', 'integer', 'exists:roles,id'],
        ], [
            'user_id.required' => 'Pilih user.',
            'role_id.exists' => 'Role tidak ditemukan.',
        ]);

        $user = User::findOrFail($data['user_id']);
        $roleId = $data['role_id'] ?: null;

        // Jangan biarkan superadmin terakhir kehilangan akses.
        if ($user->isSuperadmin() && $roleId !== $user->role_id) {
            $otherSuperadmins = User::where('role_id', $user->role_id)
                ->where('id', '!=', $user->id)
                ->count();

            if ($otherSuperadmins === 0) {
                return back()->with('error', 'Minimal harus ada satu superadmin.');
            }
        }

        $user->update([
            'role_id' => $roleId,
            // Sinkronkan is_admin supaya kode lama tetap bekerja.
            'is_admin' => $roleId !== null ? 1 : 0,
        ]);

        return back()->with('success', 'Role user '.$user->name.' diperbarui.');
    }
}
