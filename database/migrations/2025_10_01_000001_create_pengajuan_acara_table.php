<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pengajuan_acara', function (Blueprint $table) {
            $table->increments('pengajuan_id');
            $table->unsignedInteger('user_id');
            $table->unsignedInteger('ormawa_id');
            $table->unsignedInteger('direview_oleh')->nullable();
            $table->string('judul', 200);   // nama kegiatan
            $table->enum('kategori', ['formal', 'nonformal']);
            $table->text('deskripsi');
            $table->dateTime('waktu_pelaksanaan')->index();
            $table->string('lokasi', 200);
            $table->enum('status', ['diproses', 'diterima', 'ditolak'])->default('diproses')->index();
            $table->text('catatan_admin')->nullable();
            $table->timestamp('diajukan_pada')->useCurrent();
            $table->dateTime('direview_pada')->nullable();

            $table->foreign('user_id')->references('user_id')->on('users')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreign('ormawa_id')->references('ormawa_id')->on('ormawa')->restrictOnDelete()->cascadeOnUpdate();
            $table->foreign('direview_oleh')->references('user_id')->on('users')->nullOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengajuan_acara');
    }
};
