<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class BuatAdmin extends Command
{
    protected $signature = 'admin:buat
        {username : Username login admin (huruf kecil, angka, titik, minus, garis bawah)}
        {--nama= : Nama tampilan}
        {--email= : Email admin (hanya identitas, bukan untuk login)}
        {--password= : Password (kosongkan agar ditanya dengan aman)}';

    protected $description = 'Buat akun admin baru, atau ganti password admin yang sudah ada';

    public function handle(): int
    {
        $username = strtolower(trim($this->argument('username')));
        $v = Validator::make(['username' => $username], ['username' => ['required', 'regex:/^[a-z0-9._-]{3,50}$/']]);
        if ($v->fails()) {
            $this->error('Username harus 3-50 karakter: huruf kecil, angka, titik, minus, atau garis bawah.');
            return self::FAILURE;
        }

        $password = $this->option('password') ?: $this->secret('Password (min. 10 karakter)');
        if (strlen((string) $password) < 10) {
            $this->error('Password minimal 10 karakter.');
            return self::FAILURE;
        }

        $admin = User::where('username', $username)->first();
        $baru = !$admin;
        if ($baru) {
            $admin = new User();
            $admin->username = $username;
            $admin->email = $this->option('email') ?: "{$username}@admin.antikudet.local";
            if (User::where('email', strtolower($admin->email))->exists()) {
                $this->error("Email {$admin->email} sudah dipakai akun lain. Pakai --email=lain@contoh.com");
                return self::FAILURE;
            }
        }
        $admin->nama = $this->option('nama') ?: ($admin->nama ?: ucfirst($username));
        $admin->password = $password;
        $admin->role = 'admin';
        $admin->email_verified_at = $admin->email_verified_at ?: now();
        $admin->save();
        $admin->tokens()->delete(); // password berubah -> semua token API lama dicabut

        $this->info($baru ? "Admin '{$username}' dibuat. Login di /login (isi username)." : "Password admin '{$username}' diganti.");
        return self::SUCCESS;
    }
}
