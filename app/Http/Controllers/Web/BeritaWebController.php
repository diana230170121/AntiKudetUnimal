<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Berita;
use App\Models\Interaksi;
use App\Models\Ormawa;
use App\Models\ViewLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Halaman berita PUBLIK: pengunjung (viewer) tidak perlu login, hanya melihat berita. */
class BeritaWebController extends Controller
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

        $query = Berita::with(['pengajuan.ormawa:ormawa_id,nama_ormawa,jenis', 'pengajuan.lampiran'])->tayang();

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

        return view('berita.index', [
            'berita' => $query->paginate(10)->withQueryString(),
            'ormawa' => Ormawa::orderBy('jenis')->orderBy('ormawa_id')->get()->groupBy('jenis'),
        ]);
    }

    public function show(Berita $berita)
    {
        abort_if($berita->status !== 'tayang' || $berita->sudahLewat(), 404, 'Berita ini sudah tidak tayang (kegiatan telah lewat / diarsipkan).');

        ViewLog::create(['berita_id' => $berita->berita_id, 'user_id' => Auth::id()]);
        $berita->increment('jumlah_views');

        return view('berita.show', $this->dataTampil($berita) + ['pratinjau' => false]);
    }

    /** Dipakai juga oleh pratinjau admin. */
    public function dataTampil(Berita $berita): array
    {
        $berita->load(['pengajuan.ormawa', 'pengajuan.lampiran', 'penulis:user_id,nama'])
            ->loadCount([
                'interaksi as jumlah_like' => fn ($q) => $q->where('tipe', 'like'),
                'interaksi as jumlah_share' => fn ($q) => $q->where('tipe', 'share'),
            ]);

        $komentar = Interaksi::with('user:user_id,nama')
            ->where('berita_id', $berita->berita_id)->where('tipe', 'komentar')
            ->latest('created_at')->limit(50)->get();

        return compact('berita', 'komentar');
    }

    private function pastikanTayang(Berita $berita): void
    {
        abort_if($berita->status !== 'tayang' || $berita->sudahLewat(), 404);
    }

    public function like(Request $request, Berita $berita)
    {
        $this->pastikanTayang($berita);
        $kriteria = ['berita_id' => $berita->berita_id, 'user_id' => $request->user()->user_id, 'tipe' => 'like'];
        $ada = Interaksi::where($kriteria)->first();
        $ada ? $ada->delete() : Interaksi::create($kriteria);
        return back();
    }

    public function komentar(Request $request, Berita $berita)
    {
        $this->pastikanTayang($berita);
        $data = $request->validate(['isi_komentar' => 'required|string|max:1000']);
        Interaksi::create([
            'berita_id' => $berita->berita_id,
            'user_id' => $request->user()->user_id,
            'tipe' => 'komentar',
            'isi_komentar' => $data['isi_komentar'],
        ]);
        return back()->with('sukses', 'Komentar terkirim.');
    }

    public function share(Request $request, Berita $berita)
    {
        $this->pastikanTayang($berita);
        Interaksi::create(['berita_id' => $berita->berita_id, 'user_id' => $request->user()->user_id, 'tipe' => 'share']);
        return back()->with('sukses', 'Share tercatat.');
    }
}
