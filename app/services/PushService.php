<?php

namespace App\Services;

use App\Models\PushLangganan;
use Illuminate\Support\Facades\Log;

/**
 * Pengirim Web Push (Push API + VAPID). Memakai paket  minishlink/web-push.
 * Jika paket / kunci VAPID belum ada, pengiriman dilewati tanpa membuat aplikasi error
 * (notifikasi tetap tersimpan di database dan tampil di halaman Notifikasi).
 */
class PushService
{
    public static function siap(): bool
    {
        return class_exists(\Minishlink\WebPush\WebPush::class)
            && config('antikudet.vapid.public')
            && config('antikudet.vapid.private');
    }

    /**
     * @param  iterable<int>  $userIds
     * @param  array{title:string, body:string, url?:string, tag?:string}  $payload
     */
    public function kirim(iterable $userIds, array $payload): int
    {
        $ids = collect($userIds)->unique()->values();
        if ($ids->isEmpty() || !self::siap()) {
            return 0;
        }

        $terkirim = 0;
        try {
            $webPush = new \Minishlink\WebPush\WebPush(['VAPID' => [
                'subject' => config('antikudet.vapid.subject'),
                'publicKey' => config('antikudet.vapid.public'),
                'privateKey' => config('antikudet.vapid.private'),
            ]]);
            $webPush->setReuseVAPIDHeaders(true);
            $isi = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

            foreach ($ids->chunk(500) as $potongan) {
                PushLangganan::whereIn('user_id', $potongan)->chunkById(200, function ($langganan) use ($webPush, $isi, &$terkirim) {
                    foreach ($langganan as $l) {
                        $webPush->queueNotification(
                            \Minishlink\WebPush\Subscription::create([
                                'endpoint' => $l->endpoint,
                                'publicKey' => $l->p256dh,
                                'authToken' => $l->auth_token,
                                'contentEncoding' => $l->content_encoding ?: 'aes128gcm',
                            ]),
                            $isi,
                            ['TTL' => 60 * 60 * 24 * 7] // push service menyimpan sampai 7 hari bila perangkat offline
                        );
                    }
                    foreach ($webPush->flush() as $laporan) {
                        if ($laporan->isSuccess()) {
                            $terkirim++;
                        } elseif ($laporan->isSubscriptionExpired()) {
                            // langganan sudah tidak berlaku (user mencabut izin / uninstall) -> bersihkan
                            PushLangganan::where('endpoint_hash', PushLangganan::hash($laporan->getEndpoint()))->delete();
                        }
                    }
                }, 'push_id');
            }
        } catch (\Throwable $e) {
            Log::warning('Web Push gagal: ' . $e->getMessage());
        }

        return $terkirim;
    }
}
