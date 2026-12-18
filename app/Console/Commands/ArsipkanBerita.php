<?php

namespace App\Console\Commands;

use App\Models\Berita;
use Illuminate\Console\Command;

class ArsipkanBerita extends Command
{
    protected $signature = 'berita:arsipkan';
    protected $description = 'Arsipkan otomatis berita yang tanggal DAN jam pelaksanaannya sudah lewat';

    public function handle(): int
    {
        $jumlah = Berita::where('status', 'tayang')
            ->where('waktu_pelaksanaan', '<', now())
            ->update(['status' => 'arsip', 'archived_at' => now()]);

        $this->info("{$jumlah} berita diarsipkan.");
        return self::SUCCESS;
    }
}
