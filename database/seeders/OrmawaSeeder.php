<?php

namespace Database\Seeders;

use App\Models\Ormawa;
use Illuminate\Database\Seeder;

class OrmawaSeeder extends Seeder
{
    /** Daftar ada di config/antikudet.php (22 UKM, 38 Himpunan, 8 BEM). */
    public function run(): void
    {
        foreach (config('antikudet.ormawa') as $jenis => $daftar) {
            foreach ($daftar as $nama) {
                Ormawa::updateOrCreate(['nama_ormawa' => $nama], ['jenis' => $jenis]);
            }
        }
    }
}
