<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * User group / role & permission.
 *
 * Sebelumnya hanya ada kolom is_admin (1/0). Sekarang akses diatur lewat
 * role yang punya daftar izin (permission), sehingga bisa dibuat role baru
 * seperti "admin gym" yang hanya boleh membuka sebagian menu.
 *
 * Kolom is_admin TETAP dipertahankan supaya kode lama dan data lama tidak
 * rusak; nilainya disinkronkan dari role (role apa pun = admin).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('roles')) {
            Schema::create('roles', function (Blueprint $table) {
                $table->id();
                $table->string('code', 40)->unique();     // superadmin, admin_utama, admin_gym
                $table->string('name', 100);
                $table->string('description', 255)->nullable();
                $table->boolean('is_system')->default(false); // role bawaan, tidak bisa dihapus
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('permissions')) {
            Schema::create('permissions', function (Blueprint $table) {
                $table->id();
                $table->string('code', 80)->unique();     // aqwa.presensi, aqwa.member, ...
                $table->string('group', 40)->default('umum');
                $table->string('name', 120);
                $table->unsignedSmallInteger('sort_order')->default(0);
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('permission_role')) {
            Schema::create('permission_role', function (Blueprint $table) {
                $table->id();
                $table->foreignId('role_id')->constrained('roles')->cascadeOnDelete();
                $table->foreignId('permission_id')->constrained('permissions')->cascadeOnDelete();
                $table->unique(['role_id', 'permission_id']);
            });
        }

        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'role_id')) {
                $table->foreignId('role_id')->nullable()->after('is_admin')
                    ->constrained('roles')->nullOnDelete();
            }
        });

        $now = now();

        // ---------- Permission ----------
        $permissions = [
            // Sportainment
            ['code' => 'sportainment.dashboard', 'group' => 'Sportainment', 'name' => 'Dashboard Sportainment', 'sort_order' => 10],

            // AQWA — operasional
            ['code' => 'aqwa.dashboard', 'group' => 'AQWA', 'name' => 'Dashboard AQWA', 'sort_order' => 20],
            ['code' => 'aqwa.presensi', 'group' => 'AQWA', 'name' => 'Presensi & Resepsionis', 'sort_order' => 21],
            ['code' => 'aqwa.qr', 'group' => 'AQWA', 'name' => 'QR Lokasi Gym', 'sort_order' => 22],
            ['code' => 'aqwa.membership', 'group' => 'AQWA', 'name' => 'Membership', 'sort_order' => 23],
            ['code' => 'aqwa.order', 'group' => 'AQWA', 'name' => 'Pesanan & Pembayaran', 'sort_order' => 24],
            ['code' => 'aqwa.member', 'group' => 'AQWA', 'name' => 'Member (Pelanggan)', 'sort_order' => 25],

            // AQWA — penjualan
            ['code' => 'aqwa.plan', 'group' => 'AQWA', 'name' => 'Paket & Harga', 'sort_order' => 30],
            ['code' => 'aqwa.voucher', 'group' => 'AQWA', 'name' => 'Voucher', 'sort_order' => 31],
            ['code' => 'aqwa.report', 'group' => 'AQWA', 'name' => 'Laporan', 'sort_order' => 32],

            // AQWA — konten
            ['code' => 'aqwa.content', 'group' => 'AQWA', 'name' => 'Konten (Fasilitas, FAQ, Hero, Program, Jam)', 'sort_order' => 40],

            // AQWA — pengaturan
            ['code' => 'aqwa.referral', 'group' => 'AQWA', 'name' => 'Referral & Voucher Personal', 'sort_order' => 50],
            ['code' => 'aqwa.telegram', 'group' => 'AQWA', 'name' => 'Notifikasi Telegram', 'sort_order' => 51],

            // Sistem
            ['code' => 'system.users', 'group' => 'Sistem', 'name' => 'Kelola User & Role', 'sort_order' => 60],
        ];

        foreach ($permissions as $p) {
            if (! DB::table('permissions')->where('code', $p['code'])->exists()) {
                DB::table('permissions')->insert($p + ['created_at' => $now, 'updated_at' => $now]);
            }
        }

        // ---------- Role bawaan ----------
        $roles = [
            [
                'code' => 'superadmin',
                'name' => 'Superadmin',
                'description' => 'Akses penuh ke semua menu dan pengaturan.',
                'is_system' => true,
                'sort_order' => 1,
                'permissions' => '*',
            ],
            [
                'code' => 'admin_utama',
                'name' => 'Admin Utama',
                'description' => 'Akses penuh ke operasional dan konten, tanpa kelola user.',
                'is_system' => true,
                'sort_order' => 2,
                'permissions' => [
                    'sportainment.dashboard',
                    'aqwa.dashboard', 'aqwa.presensi', 'aqwa.qr', 'aqwa.membership',
                    'aqwa.order', 'aqwa.member', 'aqwa.plan', 'aqwa.voucher',
                    'aqwa.report', 'aqwa.content', 'aqwa.referral', 'aqwa.telegram',
                ],
            ],
            [
                'code' => 'admin_gym',
                'name' => 'Admin Gym',
                'description' => 'Hanya operasional harian gym: presensi, QR lokasi, dan data pelanggan.',
                'is_system' => true,
                'sort_order' => 3,
                'permissions' => [
                    'aqwa.dashboard', 'aqwa.presensi', 'aqwa.qr', 'aqwa.member',
                ],
            ],
        ];

        foreach ($roles as $r) {
            $existing = DB::table('roles')->where('code', $r['code'])->first();

            if ($existing) {
                $roleId = $existing->id;
            } else {
                $roleId = DB::table('roles')->insertGetId([
                    'code' => $r['code'],
                    'name' => $r['name'],
                    'description' => $r['description'],
                    'is_system' => $r['is_system'],
                    'sort_order' => $r['sort_order'],
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            $codes = $r['permissions'] === '*'
                ? DB::table('permissions')->pluck('code')->all()
                : $r['permissions'];

            $ids = DB::table('permissions')->whereIn('code', $codes)->pluck('id');

            foreach ($ids as $pid) {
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

        // ---------- Tugaskan role ke admin yang sudah ada ----------
        $superadminId = DB::table('roles')->where('code', 'superadmin')->value('id');
        $adminUtamaId = DB::table('roles')->where('code', 'admin_utama')->value('id');

        // Superadmin: admin@sportainmentrabbani.id
        DB::table('users')
            ->where('email', 'admin@sportainmentrabbani.id')
            ->update(['role_id' => $superadminId, 'is_admin' => 1]);

        // Admin utama: dua akun yang disebutkan
        DB::table('users')
            ->whereIn('email', ['Y20220510297@admin', 'Y20240810638@admin'])
            ->update(['role_id' => $adminUtamaId, 'is_admin' => 1]);

        // Admin lain yang belum punya role: beri admin utama supaya tidak
        // kehilangan akses setelah rilis ini.
        DB::table('users')
            ->where('is_admin', 1)
            ->whereNull('role_id')
            ->update(['role_id' => $adminUtamaId]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('role_id');
        });

        Schema::dropIfExists('permission_role');
        Schema::dropIfExists('permissions');
        Schema::dropIfExists('roles');
    }
};
