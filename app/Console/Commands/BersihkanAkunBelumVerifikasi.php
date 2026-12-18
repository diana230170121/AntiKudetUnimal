<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class BersihkanAkunBelumVerifikasi extends Command
{
    protected $signature = 'akun:bersihkan';
    protected $description = 'Hapus akun user yang tidak memverifikasi email dalam batas waktu (anti email gadungan)';

    public function handle(): int
    {
        $batas = now()->subHours((int) config('antikudet.batas_verifikasi_jam'));
        $jumlah = User::where('role', 'user')->whereNull('email_verified_at')->where('created_at', '<', $batas)->delete();
        $this->info("{$jumlah} akun belum verifikasi dihapus.");
        return self::SUCCESS;
    }
}
