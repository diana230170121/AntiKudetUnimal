<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Berita;
use App\Models\PengajuanAcara;
use App\Models\User;
use App\Models\ViewLog;
use App\Services\PengajuanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Panel admin (tanpa login; lihat middleware AdminAkses). */
class AdminWebController extends Controller
{
    public function __construct(private PengajuanService $layanan) {}

    private function admin(Request $request): User
    {
        return $request->attributes->get('admin');
    }

    private function aturanData(): array
    {
        return [
            'judul' => 'required|string|max:200',
            'kategori' => 'required|in:formal,nonformal',
            'deskripsi' => 'required|string|max:5000',
            'waktu_pelaksanaan' => 'required|date',
            'lokasi' => 'required|string|max:200',
        ];
    }

    public function dashboard()
    {
        return view('admin.dashboard', [
            'pengajuan' => PengajuanAcara::select('status', DB::raw('COUNT(*) as total'))->groupBy('status')->pluck('total', 'status'),
            'berita' => Berita::select('status', DB::raw('COUNT(*) as total'))->groupBy('status')->pluck('total', 'status'),
            'totalUser' => User::where('role', 'user')->whereNotNull('email_verified_at')->count(),
            'totalViews' => (int) Berita::sum('jumlah_views'),
            'views7Hari' => ViewLog::where('dilihat_pada', '>=', now()->subDays(7))->count(),
            'terpopuler' => Berita::orderByDesc('jumlah_views')->limit(5)->get(['berita_id', 'judul', 'jumlah_views', 'status']),
        ]);
    }

    /* ---------------- Pengajuan ---------------- */
    public function pengajuan(Request $request)
    {
        $status = in_array($request->status, ['diproses', 'diterima', 'ditolak'], true) ? $request->status : 'diproses';
        $query = PengajuanAcara::with(['ormawa:ormawa_id,nama_ormawa,jenis', 'user:user_id,nama,email'])->where('status', $status);

        if (in_array($request->jenis, ['UKM', 'Himpunan', 'BEM'], true)) {
            $query->whereHas('ormawa', fn ($o) => $o->where('jenis', $request->jenis));
        }

        return view('admin.pengajuan_index', [
            'status' => $status,
            'pengajuan' => $query->orderBy('diajukan_pada')->paginate(15)->withQueryString(),
        ]);
    }

    public function pengajuanLihat(PengajuanAcara $pengajuan)
    {
        $pengajuan->load(['lampiran', 'ormawa', 'user:user_id,nama,email', 'reviewer:user_id,nama', 'berita']);
        return view('admin.pengajuan_show', compact('pengajuan'));
    }

    /** Simpan hasil edit saja (belum disetujui). */
    public function pengajuanUbah(Request $request, PengajuanAcara $pengajuan)
    {
        $this->layanan->ubah($pengajuan, $request->validate($this->aturanData()));
        return back()->with('sukses', 'Data pengajuan diperbarui.');
    }

    /** Setujui = (opsional) simpan edit + otomatis tayang di berita. */
    public function pengajuanSetujui(Request $request, PengajuanAcara $pengajuan)
    {
        $aturan = $this->aturanData();
        $aturan['waktu_pelaksanaan'] .= '|after:now';
        $aturan['catatan_admin'] = 'nullable|string|max:1000';
        $data = $request->validate($aturan, [
            'waktu_pelaksanaan.after' => 'Waktu pelaksanaan sudah lewat. Ubah dulu waktunya sebelum menyetujui.',
        ]);
        $catatan = $data['catatan_admin'] ?? null;
        unset($data['catatan_admin']);

        $berita = $this->layanan->setujui($pengajuan, $this->admin($request), $data, $catatan);

        return redirect()->route('admin.pengajuan')
            ->with('sukses', "Disetujui. \"{$berita->judul}\" langsung tayang di berita.");
    }

    public function pengajuanTolak(Request $request, PengajuanAcara $pengajuan)
    {
        $data = $request->validate(['catatan_admin' => 'required|string|max:1000']);
        $this->layanan->tolak($pengajuan, $this->admin($request), $data['catatan_admin']);

        return redirect()->route('admin.pengajuan')->with('sukses', 'Pengajuan ditolak. Status user otomatis diperbarui.');
    }

    /* ---------------- Berita ---------------- */
    public function berita(Request $request)
    {
        $query = Berita::with('pengajuan.ormawa:ormawa_id,nama_ormawa,jenis');
        if (in_array($request->status, ['tayang', 'arsip'], true)) {
            $query->where('status', $request->status);
        }
        return view('admin.berita', [
            'berita' => $query->orderByDesc('berita_id')->paginate(15)->withQueryString(),
        ]);
    }

    /** Pratinjau berita (termasuk yang sudah diarsipkan). Tidak menambah jumlah views. */
    public function beritaLihat(Berita $berita, BeritaWebController $tampil)
    {
        return view('berita.show', $tampil->dataTampil($berita) + ['pratinjau' => true]);
    }

    public function beritaArsipkan(Berita $berita)
    {
        $berita->update(['status' => 'arsip', 'archived_at' => now()]);
        return back()->with('sukses', 'Berita diarsipkan.');
    }

    public function beritaTayangkan(Berita $berita)
    {
        if ($berita->sudahLewat()) {
            return back()->with('galat', 'Waktu pelaksanaan sudah lewat, berita tidak bisa ditayangkan kembali.');
        }
        $berita->update(['status' => 'tayang', 'archived_at' => null]);
        return back()->with('sukses', 'Berita ditayangkan kembali.');
    }
}
