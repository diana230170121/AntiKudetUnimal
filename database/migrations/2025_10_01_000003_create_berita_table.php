<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('berita', function (Blueprint $table) {
            $table->increments('berita_id');
            $table->unsignedInteger('pengajuan_id')->unique(); // satu pengajuan = satu berita
            $table->unsignedInteger('penulis_id');
            $table->string('judul', 200);
            $table->longText('isi');
            $table->enum('kategori', ['formal', 'nonformal'])->index();
            $table->dateTime('waktu_pelaksanaan');              // = batas tayang (lewat -> otomatis arsip)
            $table->enum('status', ['tayang', 'arsip'])->default('tayang');
            $table->dateTime('published_at')->nullable();
            $table->dateTime('archived_at')->nullable();
            $table->unsignedInteger('jumlah_views')->default(0);

            $table->index(['status', 'waktu_pelaksanaan'], 'idx_berita_status_waktu');
            $table->foreign('pengajuan_id')->references('pengajuan_id')->on('pengajuan_acara')
                ->restrictOnDelete()->cascadeOnUpdate();
            $table->foreign('penulis_id')->references('user_id')->on('users')
                ->restrictOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('berita');
    }
};
