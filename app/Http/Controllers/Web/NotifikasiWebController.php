<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Notifikasi;
use Illuminate\Http\Request;

class NotifikasiWebController extends Controller
{
    public function index(Request $request)
    {
        $uid = $request->user()->user_id;
        return view('notifikasi.index', [
            'belumDibaca' => Notifikasi::where('user_id', $uid)->where('sudah_dibaca', false)->count(),
            'notifikasi' => Notifikasi::with(['berita:berita_id,judul,waktu_pelaksanaan,status', 'pengajuan:pengajuan_id,judul'])
                ->where('user_id', $uid)->orderByDesc('dikirim_pada')->orderByDesc('notif_id')->paginate(20),
        ]);
    }

    public function baca(Request $request, Notifikasi $notifikasi)
    {
        abort_unless($notifikasi->user_id === $request->user()->user_id, 404);
        $notifikasi->update(['sudah_dibaca' => true]);
        return back();
    }

    public function bacaSemua(Request $request)
    {
        Notifikasi::where('user_id', $request->user()->user_id)->update(['sudah_dibaca' => true]);
        return back()->with('sukses', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
