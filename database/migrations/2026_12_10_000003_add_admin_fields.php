<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Kolom tambahan untuk operasional admin:
 * - t_sewa: bukti transfer, catatan admin, sumber booking (online/internal)
 * - m_lapangan: urutan tampil & catatan operasional
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('t_sewa', function (Blueprint $table) {
            if (! Schema::hasColumn('t_sewa', 'bukti_bayar')) {
                $table->string('bukti_bayar', 255)->nullable()->after('cara_bayar');
            }
            if (! Schema::hasColumn('t_sewa', 'catatan_admin')) {
                $table->text('catatan_admin')->nullable()->after('bukti_bayar');
            }
            if (! Schema::hasColumn('t_sewa', 'sumber')) {
                $table->string('sumber', 20)->default('online')->after('catatan_admin');
            }
            if (! Schema::hasColumn('t_sewa', 'tgl_approval')) {
                $table->datetime('tgl_approval')->nullable()->after('approved_by');
            }
        });

        Schema::table('m_lapangan', function (Blueprint $table) {
            if (! Schema::hasColumn('m_lapangan', 'urutan')) {
                $table->integer('urutan')->default(0)->after('status');
            }
            if (! Schema::hasColumn('m_lapangan', 'catatan')) {
                $table->text('catatan')->nullable()->after('urutan');
            }
        });
    }

    public function down(): void
    {
        Schema::table('t_sewa', function (Blueprint $table) {
            $table->dropColumn(['bukti_bayar', 'catatan_admin', 'sumber', 'tgl_approval']);
        });

        Schema::table('m_lapangan', function (Blueprint $table) {
            $table->dropColumn(['urutan', 'catatan']);
        });
    }
};
