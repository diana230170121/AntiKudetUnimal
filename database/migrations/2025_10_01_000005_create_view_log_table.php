<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('view_log', function (Blueprint $table) {
            $table->bigIncrements('view_id');
            $table->unsignedInteger('berita_id')->index();
            $table->unsignedInteger('user_id')->nullable(); // null = tamu
            $table->dateTime('dilihat_pada')->useCurrent();

            $table->foreign('berita_id')->references('berita_id')->on('berita')->cascadeOnDelete()->cascadeOnUpdate();
            $table->foreign('user_id')->references('user_id')->on('users')->nullOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('view_log');
    }
};
