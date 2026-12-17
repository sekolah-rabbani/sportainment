<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Penanda asal membership, supaya perpanjangan yang dibuat admin (mis. KPK
 * bulan berikutnya) bisa dibedakan dari pembelian member sendiri.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('aq_memberships', function (Blueprint $table) {
            // 'member' = dibeli member lewat checkout
            // 'admin'  = dibuat/diperpanjang admin
            if (! Schema::hasColumn('aq_memberships', 'source')) {
                $table->string('source', 20)->default('member')->after('status');
            }

            if (! Schema::hasColumn('aq_memberships', 'created_by')) {
                $table->string('created_by', 150)->nullable()->after('source');
            }
        });
    }

    public function down(): void
    {
        Schema::table('aq_memberships', function (Blueprint $table) {
            foreach (['created_by', 'source'] as $column) {
                if (Schema::hasColumn('aq_memberships', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
