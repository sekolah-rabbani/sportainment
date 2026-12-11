<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Blokir jadwal: maintenance, acara internal/sekolah, event, atau hold.
 * Satu baris bisa menutup satu lapangan, satu jenis lapangan, atau semua.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('m_lapangan_blok', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_lapangan')->nullable()->index();
            $table->unsignedBigInteger('id_jenis_lapang')->nullable()->index();
            $table->string('tipe', 20)->default('maintenance');
            $table->string('judul', 150);
            $table->text('keterangan')->nullable();
            $table->date('tgl_mulai');
            $table->date('tgl_selesai');
            $table->time('jam_mulai')->nullable();
            $table->time('jam_selesai')->nullable();
            $table->boolean('is_all_day')->default(true);
            $table->boolean('status')->default(true);
            $table->string('created_by', 100)->nullable();
            $table->string('updated_by', 100)->nullable();
            $table->timestamps();

            $table->index(['tgl_mulai', 'tgl_selesai']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('m_lapangan_blok');
    }
};
