<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Notifikasi;
use Illuminate\Http\Request;

/** Sisi baca notifikasi (pembuatannya lewat NotifikasiService / command notifikasi:kirim). */
class NotifikasiController extends Controller
{
    public function index(Request $request)
    {
        $uid = $request->user()->user_id;
        $query = Notifikasi::with(['berita:berita_id,judul,waktu_pelaksanaan,status', 'pengajuan:pengajuan_id,judul'])
            ->where('user_id', $uid);

        if ($request->boolean('belum_dibaca')) {
            $query->where('sudah_dibaca', false);
        }

        return response()->json([
            'belum_dibaca' => Notifikasi::where('user_id', $uid)->where('sudah_dibaca', false)->count(),
            'data' => $query->orderByDesc('dikirim_pada')->paginate(20),
        ]);
    }

    public function baca(Request $request, Notifikasi $notifikasi)
    {
        abort_unless($notifikasi->user_id === $request->user()->user_id, 404);
        $notifikasi->update(['sudah_dibaca' => true]);
        return response()->json($notifikasi);
    }

    public function bacaSemua(Request $request)
    {
        Notifikasi::where('user_id', $request->user()->user_id)->update(['sudah_dibaca' => true]);
        return response()->json(['message' => 'Semua notifikasi ditandai sudah dibaca.']);
    }
}
