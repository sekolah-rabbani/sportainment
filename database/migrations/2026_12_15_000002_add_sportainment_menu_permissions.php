<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Izin per menu untuk admin Sportainment.
 *
 * Sebelumnya sisi Sportainment hanya punya satu izin (sportainment.dashboard),
 * sehingga tidak bisa membatasi menu seperti Booking, Jadwal, Lapangan, dsb.
 * Migrasi ini memecahnya menjadi izin per menu dan memberi izin tersebut ke
 * role yang sebelumnya sudah bisa membuka admin Sportainment.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        $permissions = [
            ['code' => 'sportainment.booking', 'group' => 'Sportainment', 'name' => 'Booking & Approval', 'sort_order' => 11],
            ['code' => 'sportainment.jadwal', 'group' => 'Sportainment', 'name' => 'Jadwal & Blokir', 'sort_order' => 12],
            ['code' => 'sportainment.lapangan', 'group' => 'Sportainment', 'name' => 'Lapangan', 'sort_order' => 13],
            ['code' => 'sportainment.sesi', 'group' => 'Sportainment', 'name' => 'Sesi & Harga', 'sort_order' => 14],
            ['code' => 'sportainment.crm', 'group' => 'Sportainment', 'name' => 'CRM', 'sort_order' => 15],
            ['code' => 'sportainment.user', 'group' => 'Sportainment', 'name' => 'Pengguna', 'sort_order' => 16],
            ['code' => 'sportainment.artikel', 'group' => 'Sportainment', 'name' => 'Artikel', 'sort_order' => 17],
            ['code' => 'sportainment.diskon', 'group' => 'Sportainment', 'name' => 'Voucher Sportainment', 'sort_order' => 18],
        ];

        foreach ($permissions as $p) {
            if (! DB::table('permissions')->where('code', $p['code'])->exists()) {
                DB::table('permissions')->insert($p + ['created_at' => $now, 'updated_at' => $now]);
            }
        }

        // Role yang sudah punya sportainment.dashboard otomatis diberi semua
        // izin Sportainment, supaya tidak kehilangan akses setelah rilis ini.
        $codes = array_column($permissions, 'code');
        $newIds = DB::table('permissions')->whereIn('code', $codes)->pluck('id');

        $roleIds = DB::table('permission_role')
            ->join('permissions', 'permissions.id', '=', 'permission_role.permission_id')
            ->where('permissions.code', 'sportainment.dashboard')
            ->pluck('permission_role.role_id')
            ->unique();

        foreach ($roleIds as $roleId) {
            foreach ($newIds as $pid) {
                $exists = DB::table('permission_role')
                    ->where('role_id', $roleId)->where('permission_id', $pid)->exists();

                if (! $exists) {
                    DB::table('permission_role')->insert([
                        'role_id' => $roleId,
                        'permission_id' => $pid,
                    ]);
                }
            }
        }
    }

    public function down(): void
    {
        $codes = [
            'sportainment.booking', 'sportainment.jadwal', 'sportainment.lapangan',
            'sportainment.sesi', 'sportainment.crm', 'sportainment.user',
            'sportainment.artikel', 'sportainment.diskon',
        ];

        $ids = DB::table('permissions')->whereIn('code', $codes)->pluck('id');

        DB::table('permission_role')->whereIn('permission_id', $ids)->delete();
        DB::table('permissions')->whereIn('code', $codes)->delete();
    }
};
