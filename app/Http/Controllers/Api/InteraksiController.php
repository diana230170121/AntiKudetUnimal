<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Berita;
use App\Models\Interaksi;
use Illuminate\Http\Request;

/** Nice to have: like / komentar / share. */
class InteraksiController extends Controller
{
    private function pastikanTayang(Berita $berita): void
    {
        abort_if($berita->status !== 'tayang' || $berita->sudahLewat(), 404, 'Berita tidak ditemukan.');
    }

    public function daftarKomentar(Berita $berita)
    {
        return Interaksi::with('user:user_id,nama')
            ->where('berita_id', $berita->berita_id)->where('tipe', 'komentar')
            ->latest('created_at')->paginate(20);
    }

    public function like(Request $request, Berita $berita)
    {
        $this->pastikanTayang($berita);
        $kriteria = ['berita_id' => $berita->berita_id, 'user_id' => $request->user()->user_id, 'tipe' => 'like'];

        $ada = Interaksi::where($kriteria)->first();
        $ada ? $ada->delete() : Interaksi::create($kriteria);

        return response()->json([
            'liked' => !$ada,
            'jumlah_like' => Interaksi::where('berita_id', $berita->berita_id)->where('tipe', 'like')->count(),
        ]);
    }

    public function komentar(Request $request, Berita $berita)
    {
        $this->pastikanTayang($berita);
        $data = $request->validate(['isi_komentar' => 'required|string|max:1000']);

        $komentar = Interaksi::create([
            'berita_id' => $berita->berita_id,
            'user_id' => $request->user()->user_id,
            'tipe' => 'komentar',
            'isi_komentar' => $data['isi_komentar'],
        ]);
        return response()->json($komentar->load('user:user_id,nama'), 201);
    }

    public function hapusKomentar(Request $request, Interaksi $interaksi)
    {
        abort_unless($interaksi->tipe === 'komentar', 404);
        abort_unless($interaksi->user_id === $request->user()->user_id, 403);
        $interaksi->delete();
        return response()->json(['message' => 'Komentar dihapus.']);
    }

    public function share(Request $request, Berita $berita)
    {
        $this->pastikanTayang($berita);
        Interaksi::create(['berita_id' => $berita->berita_id, 'user_id' => $request->user()->user_id, 'tipe' => 'share']);
        return response()->json(['message' => 'Share tercatat.'], 201);
    }
}
