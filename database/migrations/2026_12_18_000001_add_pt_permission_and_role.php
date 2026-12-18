<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Permission & role untuk Personal Trainer.
 *
 *  - permission aqwa.pt: kelola PT, paket PT, jadwal sesi
 *  - role personal_trainer: hanya akses PT (dashboard, presensi PT, paket PT)
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        // Permission baru.
        $exists = DB::table('permissions')->where('code', 'aqwa.pt')->exists();

        if (! $exists) {
            DB::table('permissions')->insert([
                'code' => 'aqwa.pt',
                'name' => 'Personal Trainer',
                'group' => 'AQWA',
                'sort_order' => 24,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $permissionId = DB::table('permissions')->where('code', 'aqwa.pt')->value('id');

        // Role personal_trainer.
        $roleId = DB::table('roles')->where('code', 'personal_trainer')->value('id');

        if (! $roleId) {
            $roleId = DB::table('roles')->insertGetId([
                'code' => 'personal_trainer',
                'name' => 'Personal Trainer',
                'description' => 'Akses terbatas ke modul Personal Trainer',
                'is_system' => false,
                'sort_order' => 40,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        // Role PT dapat izin PT + presensi (untuk check-in sesi).
        $codes = ['aqwa.pt', 'aqwa.presensi', 'aqwa.dashboard'];

        foreach ($codes as $code) {
            $pid = DB::table('permissions')->where('code', $code)->value('id');

            if (! $pid) {
                continue;
            }

            $has = DB::table('permission_role')
                ->where('role_id', $roleId)
                ->where('permission_id', $pid)
                ->exists();

            if (! $has) {
                DB::table('permission_role')->insert([
                    'role_id' => $roleId,
                    'permission_id' => $pid,
                ]);
            }
        }

        // Superadmin otomatis punya semua izin (tidak perlu insert).
        // Admin utama juga perlu akses PT.
        $adminUtama = DB::table('roles')->where('code', 'admin_utama')->value('id');

        if ($adminUtama && $permissionId) {
            $has = DB::table('permission_role')
                ->where('role_id', $adminUtama)
                ->where('permission_id', $permissionId)
                ->exists();

            if (! $has) {
                DB::table('permission_role')->insert([
                    'role_id' => $adminUtama,
                    'permission_id' => $permissionId,
                ]);
            }
        }
    }

    public function down(): void
    {
        $roleId = DB::table('roles')->where('code', 'personal_trainer')->value('id');

        if ($roleId) {
            DB::table('permission_role')->where('role_id', $roleId)->delete();
            DB::table('roles')->where('id', $roleId)->delete();
        }

        $permissionId = DB::table('permissions')->where('code', 'aqwa.pt')->value('id');

        if ($permissionId) {
            DB::table('permission_role')->where('permission_id', $permissionId)->delete();
            DB::table('permissions')->where('id', $permissionId)->delete();
        }
    }
};
