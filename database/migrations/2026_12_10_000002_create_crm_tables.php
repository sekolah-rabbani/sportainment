<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('t_crm_lead', function (Blueprint $table) {
            $table->id();
            $table->string('nama', 150);
            $table->string('no_hp', 20)->nullable();
            $table->string('email', 150)->nullable();
            $table->string('instansi', 150)->nullable();
            $table->string('sumber', 30)->default('whatsapp');
            $table->string('minat', 100)->nullable();
            $table->string('status', 30)->default('baru');
            $table->unsignedBigInteger('nilai_potensi')->default(0);
            $table->text('catatan')->nullable();
            $table->date('next_follow_up')->nullable();
            $table->unsignedBigInteger('id_user')->nullable()->index();
            $table->string('assigned_to', 100)->nullable();
            $table->string('created_by', 100)->nullable();
            $table->timestamps();

            $table->index(['status', 'next_follow_up']);
        });

        Schema::create('t_crm_aktivitas', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('id_lead')->index();
            $table->string('tipe', 30)->default('catatan');
            $table->string('ringkasan', 200);
            $table->text('hasil')->nullable();
            $table->string('created_by', 100)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('t_crm_aktivitas');
        Schema::dropIfExists('t_crm_lead');
    }
};
