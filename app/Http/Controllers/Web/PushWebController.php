<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\PushLangganan;
use Illuminate\Http\Request;

/** Menyimpan / menghapus langganan Web Push milik user yang sedang login. */
class PushWebController extends Controller
{
    public function simpan(Request $request)
    {
        $data = $request->validate([
            'endpoint' => 'required|url|max:2000',
            'keys.p256dh' => 'required|string|max:255',
            'keys.auth' => 'required|string|max:100',
            'contentEncoding' => 'nullable|string|max:20',
        ]);

        // endpoint unik per browser: jika perangkat dipakai akun lain, langganan pindah ke akun yang login sekarang
        PushLangganan::updateOrCreate(
            ['endpoint_hash' => PushLangganan::hash($data['endpoint'])],
            [
                'user_id' => $request->user()->user_id,
                'endpoint' => $data['endpoint'],
                'p256dh' => $data['keys']['p256dh'],
                'auth_token' => $data['keys']['auth'],
                'content_encoding' => $data['contentEncoding'] ?? 'aes128gcm',
                'user_agent' => substr((string) $request->userAgent(), 0, 255),
            ]
        );

        return response()->json(['ok' => true]);
    }

    public function hapus(Request $request)
    {
        $data = $request->validate(['endpoint' => 'required|url|max:2000']);
        PushLangganan::where('endpoint_hash', PushLangganan::hash($data['endpoint']))
            ->where('user_id', $request->user()->user_id)->delete();

        return response()->json(['ok' => true]);
    }
}
