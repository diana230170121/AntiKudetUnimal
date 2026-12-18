<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lampiran', function (Blueprint $table) {
            $table->increments('lampiran_id');
            $table->unsignedInteger('pengajuan_id')->index();
            $table->string('file_path');
            $table->enum('tipe_file', ['poster', 'gambar'])->default('poster');

            $table->foreign('pengajuan_id')->references('pengajuan_id')->on('pengajuan_acara')
                ->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lampiran');
    }
};
