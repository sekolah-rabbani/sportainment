<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Perbaiki payment_type yang tidak sesuai dengan payment_method.
 *
 * Bug: perpanjangan yang dibuat admin selalu menyimpan payment_type = 'cash'
 * walau metodenya transfer manual / bank tertentu. Akibatnya halaman pesanan
 * menampilkan panel "Bayar di Tempat" padahal metodenya BCA Syariah.
 *
 * Aturan yang benar:
 *   payment_method = 'cash' atau 'kpk'  -> payment_type = 'cash'
 *   payment_method = 'qris_static'      -> payment_type = 'qris_static'
 *   payment_method = 'tripay_*'         -> payment_type = 'tripay'
 *   selain itu (bank transfer)          -> payment_type = 'manual'
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('aq_orders')) {
            return;
        }

        $rows = DB::table('aq_orders')
            ->whereNotNull('payment_method')
            ->where('payment_method', '!=', '')
            ->get(['id', 'payment_type', 'payment_method']);

        foreach ($rows as $row) {
            $expected = $this->expectedType((string) $row->payment_method);

            if ($expected !== null && $expected !== $row->payment_type) {
                DB::table('aq_orders')->where('id', $row->id)->update(['payment_type' => $expected]);
            }
        }
    }

    public function down(): void
    {
        // Tidak dikembalikan: ini perbaikan data.
    }

    protected function expectedType(string $method): ?string
    {
        return match (true) {
            in_array($method, ['cash', 'kpk'], true) => 'cash',
            $method === 'qris_static' => 'qris_static',
            str_starts_with($method, 'tripay') => 'tripay',
            default => 'manual',
        };
    }
};
