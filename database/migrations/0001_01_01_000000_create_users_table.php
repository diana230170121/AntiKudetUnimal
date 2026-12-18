<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Menimpa migration users bawaan Laravel (ormawa harus dibuat lebih dulu dari users).
//
// PERAN (role):
//   admin  = pengelola. Login di /admin/login dengan USERNAME + password (kolom username).
//            Juga menjadi identitas untuk kolom direview_oleh / penulis_id.
//   user   = mahasiswa. Wajib login dengan email @unimal.ac.id / @mhs.unimal.ac.id.
//   viewer = pengunjung biasa. TIDAK punya akun, tidak login, tidak dapat notifikasi
//            (sehingga tidak ada barisnya di tabel ini).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ormawa', function (Blueprint $table) {
            $table->increments('ormawa_id');
            $table->string('nama_ormawa', 150)->unique();
            $table->enum('jenis', ['UKM', 'Himpunan', 'BEM'])->index();
            $table->text('deskripsi')->nullable();
        });

        Schema::create('users', function (Blueprint $table) {
            $table->increments('user_id');
            $table->string('nama', 100);
            $table->string('username', 50)->nullable()->unique(); // hanya diisi untuk admin
            $table->string('email', 150)->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->enum('role', ['admin', 'user'])->default('user')->index();
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('users');
        Schema::dropIfExists('ormawa');
    }
};
