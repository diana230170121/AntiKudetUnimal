<?php

namespace App\Console\Commands;

use App\Services\NotifikasiService;
use Illuminate\Console\Command;

class KirimNotifikasi extends Command
{
    protected $signature = 'notifikasi:kirim';
    protected $description = 'Kirim pengingat acara (H-7 s/d hari-H) ke user lewat database + Web Push';

    public function handle(NotifikasiService $notifikasi): int
    {
        $hasil = $notifikasi->pengingatHarian();
        $this->info("{$hasil['notifikasi']} notifikasi dibuat, {$hasil['push']} push terkirim.");
        return self::SUCCESS;
    }
}
