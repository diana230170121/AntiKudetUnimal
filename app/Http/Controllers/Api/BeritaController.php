<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Berita;
use App\Models\ViewLog;
use Illuminate\Http\Request;

/** Proses 4.0 - tampil & cari berita (publik). */
class BeritaController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'q' => 'nullable|string|max:100',
            'kategori' => 'nullable|in:formal,nonformal',
            'jenis' => 'nullable|in:UKM,Himpunan,BEM',
            'ormawa_id' => 'nullable|integer',
            'urut' => 'nullable|in:terdekat,terbaru,terpopuler',
        ]);

        $query = Berita::with(['pengajuan.ormawa:ormawa_id,nama_ormawa,jenis', 'pengajuan.lampiran'])
            ->tayang();

        if ($q = $request->q) {
            $query->where(fn ($w) => $w->where('judul', 'like', "%{$q}%")->orWhere('isi', 'like', "%{$q}%"));
        }
        if ($request->filled('kategori')) {
            $query->where('kategori', $request->kategori);
        }
        if ($request->filled('jenis')) {
            $query->jenisOrmawa($request->jenis);
        }
        if ($request->filled('ormawa_id')) {
            $query->whereHas('pengajuan', fn ($p) => $p->where('ormawa_id', $request->ormawa_id));
        }

        match ($request->urut) {
            'terbaru' => $query->orderByDesc('published_at'),
            'terpopuler' => $query->orderByDesc('jumlah_views'),
            default => $query->orderBy('waktu_pelaksanaan'),
        };

        return $query->paginate(10)->through(fn ($b) => $b->makeHidden('isi'));
    }

    public function show(Request $request, Berita $berita)
    {
        if ($berita->status !== 'tayang' || $berita->sudahLewat()) {
            return response()->json(['message' => 'Berita tidak ditemukan.'], 404);
        }

        // catat view (tamu: user_id = null)
        ViewLog::create(['berita_id' => $berita->berita_id, 'user_id' => $request->user('sanctum')?->user_id]);
        $berita->increment('jumlah_views');

        $berita->load(['pengajuan.ormawa', 'pengajuan.lampiran', 'penulis:user_id,nama'])
            ->loadCount([
                'interaksi as jumlah_like' => fn ($q) => $q->where('tipe', 'like'),
                'interaksi as jumlah_komentar' => fn ($q) => $q->where('tipe', 'komentar'),
                'interaksi as jumlah_share' => fn ($q) => $q->where('tipe', 'share'),
            ]);

        return response()->json($berita);
    }
}
