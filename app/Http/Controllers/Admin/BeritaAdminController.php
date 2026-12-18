<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Berita;
use App\Models\Interaksi;
use Illuminate\Http\Request;

class BeritaAdminController extends Controller
{
    /** Semua berita (tayang + arsip). Arsip = ?status=arsip */
    public function index(Request $request)
    {
        $request->validate(['status' => 'nullable|in:tayang,arsip']);

        $query = Berita::with('pengajuan.ormawa:ormawa_id,nama_ormawa,jenis');
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        return $query->orderByDesc('berita_id')->paginate(15)->through(fn ($b) => $b->makeHidden('isi'));
    }

    public function update(Request $request, Berita $berita)
    {
        $data = $request->validate([
            'judul' => 'sometimes|required|string|max:200',
            'isi' => 'sometimes|required|string',
            'kategori' => 'sometimes|required|in:formal,nonformal',
            'waktu_pelaksanaan' => 'sometimes|required|date',
        ]);
        $berita->update($data);
        return response()->json($berita);
    }

    public function arsipkan(Berita $berita)
    {
        $berita->update(['status' => 'arsip', 'archived_at' => now()]);
        return response()->json(['message' => 'Berita diarsipkan.', 'berita' => $berita]);
    }

    public function tayangkan(Berita $berita)
    {
        abort_if($berita->sudahLewat(), 422, 'Waktu pelaksanaan sudah lewat. Ubah waktu terlebih dahulu.');
        $berita->update(['status' => 'tayang', 'archived_at' => null]);
        return response()->json(['message' => 'Berita ditayangkan kembali.', 'berita' => $berita]);
    }

    public function hapusKomentar(Interaksi $interaksi)
    {
        abort_unless($interaksi->tipe === 'komentar', 404);
        $interaksi->delete();
        return response()->json(['message' => 'Komentar dihapus.']);
    }
}
