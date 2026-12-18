<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Langganan Web Push: satu baris = satu browser/perangkat milik satu user.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('push_langganan', function (Blueprint $table) {
            $table->increments('push_id');
            $table->unsignedInteger('user_id')->index();
            $table->string('endpoint_hash', 64)->unique(); // sha256(endpoint), karena endpoint panjang
            $table->text('endpoint');
            $table->string('p256dh', 255);
            $table->string('auth_token', 100);
            $table->string('content_encoding', 20)->default('aes128gcm');
            $table->string('user_agent', 255)->nullable();
            $table->timestamps();

            $table->foreign('user_id')->references('user_id')->on('users')->cascadeOnDelete()->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('push_langganan');
    }
};
