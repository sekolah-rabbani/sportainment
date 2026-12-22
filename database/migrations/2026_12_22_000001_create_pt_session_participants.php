<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Peserta sesi PT (sesi berbarengan / grup).
 *
 * Satu sesi PT bisa diikuti beberapa member sekaligus dengan satu Personal
 * Trainer yang sama. Pemilik sesi (aq_pt_sessions.user_id) juga dicatat
 * sebagai peserta, supaya daftar peserta selalu lengkap.
 *
 * Kuota tetap dipotong dari paket masing-masing peserta.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('aq_pt_session_participants')) {
            return;
        }

        Schema::create('aq_pt_session_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pt_session_id')->constrained('aq_pt_sessions')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('aq_users')->cascadeOnDelete();
            $table->foreignId('pt_package_id')->constrained('aq_pt_packages')->cascadeOnDelete();

            // Presensi per peserta: sesi grup bisa hadir sebagian.
            $table->enum('status', ['scheduled', 'ongoing', 'done', 'missed', 'cancelled'])
                ->default('scheduled');
            $table->unsignedSmallInteger('sessions_used')->default(1);

            $table->timestamp('checked_in_at')->nullable();
            $table->timestamp('checked_out_at')->nullable();
            $table->string('checked_in_by', 100)->nullable();
            $table->string('checked_out_by', 100)->nullable();

            $table->text('note')->nullable();
            $table->string('added_by', 100)->nullable();
            $table->timestamps();

            // Satu member hanya boleh sekali di sesi yang sama.
            $table->unique(['pt_session_id', 'user_id']);
            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('aq_pt_session_participants');
    }
};
