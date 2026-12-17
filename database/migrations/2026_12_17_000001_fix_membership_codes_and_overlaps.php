<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Perbaiki data membership yang terlanjur bermasalah:
 *
 *  1. Nomor member harus permanen. Sebelumnya perpanjangan lewat admin
 *     membuat kode baru, sehingga satu user punya beberapa kode member.
 *     Semua baris disamakan ke kode permanen di aq_users.member_code
 *     (atau kode membership pertama kalau kolom itu kosong).
 *
 *  2. Periode membership tidak boleh beririsan. Kalau ada yang beririsan,
 *     yang lebih baru digeser mulai setelah periode sebelumnya berakhir.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('aq_memberships')) {
            return;
        }

        // ---------- 1. Samakan nomor member ----------
        $userIds = DB::table('aq_memberships')->distinct()->pluck('user_id');

        foreach ($userIds as $userId) {
            $permanent = DB::table('aq_users')->where('id', $userId)->value('member_code');

            if (! $permanent) {
                // Ambil dari membership pertama, lalu simpan sebagai permanen.
                $permanent = DB::table('aq_memberships')
                    ->where('user_id', $userId)
                    ->orderBy('id')
                    ->value('member_code');

                if ($permanent) {
                    DB::table('aq_users')->where('id', $userId)->update(['member_code' => $permanent]);
                }
            }

            if (! $permanent) {
                continue;
            }

            DB::table('aq_memberships')
                ->where('user_id', $userId)
                ->where('member_code', '!=', $permanent)
                ->update(['member_code' => $permanent]);
        }

        // ---------- 2. Rapikan periode yang beririsan ----------
        $userIds = DB::table('aq_memberships')
            ->where('status', '!=', 'cancelled')
            ->distinct()
            ->pluck('user_id');

        foreach ($userIds as $userId) {
            $rows = DB::table('aq_memberships')
                ->where('user_id', $userId)
                ->where('status', '!=', 'cancelled')
                ->orderBy('starts_at')
                ->orderBy('id')
                ->get(['id', 'starts_at', 'ends_at', 'duration_days']);

            $prevEnd = null;

            foreach ($rows as $row) {
                $start = \Carbon\Carbon::parse($row->starts_at)->startOfDay();
                $days = (int) ($row->duration_days ?: 30);

                if ($prevEnd !== null && $start->lte($prevEnd)) {
                    // Geser supaya mulai sehari setelah periode sebelumnya.
                    $start = $prevEnd->copy()->addDay();
                    $end = $start->copy()->addDays($days - 1);

                    DB::table('aq_memberships')->where('id', $row->id)->update([
                        'starts_at' => $start->toDateString(),
                        'ends_at' => $end->toDateString(),
                    ]);
                } else {
                    $end = \Carbon\Carbon::parse($row->ends_at)->startOfDay();
                }

                $prevEnd = $end;
            }
        }
    }

    public function down(): void
    {
        // Tidak dikembalikan: ini perbaikan data.
    }
};
