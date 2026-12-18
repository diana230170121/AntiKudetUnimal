<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notifikasi', function (Blueprint $table) {
            $table->increments('notif_id');
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('berita_id')->nullable();
            $table->unsignedInteger('pengajuan_id')->nullable();
            // baru | H-7 ... H-1 | hari_H | pengajuan_diterima | pengajuan_ditolak
            $table->string('tipe', 30);
            $table->string('pesan', 255)->nullable();
            $table->boolean('sudah_dibaca')->default(false);
            $table->dateTime('dikirim_pada')->useCurrent();

            $table->unique(['user_id', 'berita_id', 'tipe'], 'uq_notif_user_berita_tipe');
            $table->index(['user_id', 'sudah_dibaca'], 'idx_notif_user_dibaca');
            $table->foreign('user_id')->references('user_id')->on('users')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign('berita_id')->references('berita_id')->on('berita')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign('pengajuan_id')->references('pengajuan_id')->on('pengajuan_acara')->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifikasi');
    }
};
