<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Membuat akun admin pertama dari .env:
 *   ADMIN_USERNAME (default: admin)
 *   ADMIN_PASSWORD (jika kosong, dibuat acak dan DITAMPILKAN SEKALI di layar)
 * Login di /admin/login. Ganti password kapan saja: php artisan admin:buat <username>
 */
class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $username = strtolower(trim((string) config('antikudet.admin_username'))) ?: 'admin';
        $password = (string) config('antikudet.admin_password');
        $acak = $password === '';
        if ($acak) {
            $password = Str::password(16, symbols: false);
        }

        $admin = User::where('username', $username)->first()
            // akun admin cadangan (dibuat otomatis tanpa username) diambil alih agar tidak bentrok email
            ?? User::where('role', 'admin')->whereNull('username')->orderBy('user_id')->first()
            ?? new User();
        $baru = !$admin->exists;

        // Admin sudah ada & password .env kosong -> jangan menimpa password yang sudah dipakai.
        if (!$baru && $acak) {
            $this->command?->info("Admin '{$username}' sudah ada, password tidak diubah.");
            return;
        }

        $admin->username = $username;
        $admin->nama = $admin->nama ?: 'Admin AntiKudet';
        $admin->email = $admin->email ?: 'admin@unimal.ac.id';
        $admin->password = $password;
        $admin->role = 'admin';
        $admin->email_verified_at = $admin->email_verified_at ?: now();
        $admin->save();

        if ($acak) {
            $this->command?->warn("Akun admin dibuat -> username: {$username} | password: {$password}");
            $this->command?->warn('Catat sekarang, password ini tidak ditampilkan lagi. Ganti dengan: php artisan admin:buat ' . $username);
        } else {
            $this->command?->info("Akun admin '{$username}' siap (password dari ADMIN_PASSWORD di .env).");
        }
    }
}
