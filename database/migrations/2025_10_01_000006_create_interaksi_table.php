<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('interaksi', function (Blueprint $table) {
            $table->increments('interaksi_id');
            $table->unsignedInteger('berita_id');
            $table->unsignedInteger('user_id');
            $table->enum('tipe', ['like', 'komentar', 'share']);
            $table->text('isi_komentar')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['berita_id', 'tipe'], 'idx_interaksi_berita');
            $table->foreign('berita_id')->references('berita_id')->on('berita')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign('user_id')->references('user_id')->on('users')->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('interaksi');
    }
};
