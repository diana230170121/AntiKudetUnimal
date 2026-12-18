<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class BuatKunciVapid extends Command
{
    protected $signature = 'push:vapid {--tulis : Langsung tulis ke file .env}';
    protected $description = 'Buat pasangan kunci VAPID (P-256) untuk Web Push';

    public function handle(): int
    {
        $kunci = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC]);
        if (!$kunci) {
            $this->error('Gagal membuat kunci. Pastikan ekstensi openssl PHP aktif.');
            return self::FAILURE;
        }
        $ec = openssl_pkey_get_details($kunci)['ec'];
        $b64 = fn (string $x) => rtrim(strtr(base64_encode($x), '+/', '-_'), '=');
        $pad = fn (string $x) => str_pad($x, 32, "\0", STR_PAD_LEFT);

        $publik = $b64("\x04" . $pad($ec['x']) . $pad($ec['y']));
        $privat = $b64($pad($ec['d']));

        if ($this->option('tulis')) {
            $env = base_path('.env');
            $isi = file_exists($env) ? file_get_contents($env) : '';
            foreach (['VAPID_PUBLIC_KEY' => $publik, 'VAPID_PRIVATE_KEY' => $privat] as $k => $v) {
                $isi = preg_match("/^{$k}=.*$/m", $isi)
                    ? preg_replace("/^{$k}=.*$/m", "{$k}={$v}", $isi)
                    : rtrim($isi) . "\n{$k}={$v}\n";
            }
            file_put_contents($env, $isi);
            $this->info('Kunci VAPID ditulis ke .env');
        } else {
            $this->line("VAPID_PUBLIC_KEY={$publik}");
            $this->line("VAPID_PRIVATE_KEY={$privat}");
        }
        return self::SUCCESS;
    }
}
