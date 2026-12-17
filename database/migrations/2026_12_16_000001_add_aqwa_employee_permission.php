<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Izin menu "Karyawan & KPK" di admin AQWA.
 *
 * Diberikan ke superadmin dan admin utama. Admin gym tidak perlu, karena
 * ini data keuangan/HR.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('permissions')) {
            return;
        }

        $now = now();

        $exists = DB::table('permissions')->where('code', 'aqwa.employee')->exists();

        if (! $exists) {
            DB::table('permissions')->insert([
                'code' => 'aqwa.employee',
                'name' => 'Karyawan & KPK',
                'group' => 'AQWA',
                'sort_order' => 25,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $permissionId = DB::table('permissions')->where('code', 'aqwa.employee')->value('id');

        if (! $permissionId) {
            return;
        }

        // Berikan ke semua role yang bukan admin_gym (superadmin & admin utama).
        $roleIds = DB::table('roles')
            ->whereIn('code', ['superadmin', 'admin_utama'])
            ->pluck('id');

        foreach ($roleIds as $roleId) {
            $has = DB::table('permission_role')
                ->where('role_id', $roleId)
                ->where('permission_id', $permissionId)
                ->exists();

            if (! $has) {
                DB::table('permission_role')->insert([
                    'role_id' => $roleId,
                    'permission_id' => $permissionId,
                ]);
            }
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('permissions')) {
            return;
        }

        $permissionId = DB::table('permissions')->where('code', 'aqwa.employee')->value('id');

        if ($permissionId) {
            DB::table('permission_role')->where('permission_id', $permissionId)->delete();
            DB::table('permissions')->where('id', $permissionId)->delete();
        }
    }
};
