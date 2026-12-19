<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom tambahan untuk akun yang dibuatkan admin.
 *
 *  - password_set_at   : null = user belum pernah menentukan password sendiri
 *  - created_by_admin  : nama admin yang membuat akun
 *  - invite_sent_at    : kapan tautan atur password terakhir dikirim
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('aq_users', function (Blueprint $table) {
            if (! Schema::hasColumn('aq_users', 'password_set_at')) {
                $table->timestamp('password_set_at')->nullable()->after('password');
            }

            if (! Schema::hasColumn('aq_users', 'created_by_admin')) {
                $table->string('created_by_admin', 150)->nullable()->after('password_set_at');
            }

            if (! Schema::hasColumn('aq_users', 'invite_sent_at')) {
                $table->timestamp('invite_sent_at')->nullable()->after('created_by_admin');
            }
        });

        // Akun lama yang sudah punya password dianggap sudah set sendiri.
        \Illuminate\Support\Facades\DB::table('aq_users')
            ->whereNull('password_set_at')
            ->whereNotNull('password')
            ->update(['password_set_at' => \Illuminate\Support\Facades\DB::raw('created_at')]);
    }

    public function down(): void
    {
        Schema::table('aq_users', function (Blueprint $table) {
            foreach (['password_set_at', 'created_by_admin', 'invite_sent_at'] as $col) {
                if (Schema::hasColumn('aq_users', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
