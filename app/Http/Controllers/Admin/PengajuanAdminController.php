<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PengajuanAcara;
use App\Services\PengajuanService;
use Illuminate\Http\Request;

/** API admin (tanpa login; dijaga middleware 'admin'). Logika sama dengan panel web: PengajuanService. */
class PengajuanAdminController extends Controller
{
    public function __construct(private PengajuanService $layanan) {}

    public function index(Request $request)
    {
        $request->validate(['status' => 'nullable|in:diproses,diterima,ditolak', 'jenis' => 'nullable|in:UKM,Himpunan,BEM']);

        $query = PengajuanAcara::with(['ormawa:ormawa_id,nama_ormawa,jenis', 'user:user_id,nama,email'])
            ->where('status', $request->input('status', 'diproses'));

        if ($request->filled('jenis')) {
            $query->whereHas('ormawa', fn ($o) => $o->where('jenis', $request->jenis));
        }
        if ($q = $request->q) {
            $query->where('judul', 'like', "%{$q}%");
        }
        return $query->orderBy('diajukan_pada')->paginate(15);
    }

    public function show(PengajuanAcara $pengajuan)
    {
        return response()->json($pengajuan->load(['lampiran', 'ormawa', 'user:user_id,nama,email', 'reviewer:user_id,nama', 'berita']));
    }

    /** Admin mengedit data pengajuan sebelum disetujui. */
    public function update(Request $request, PengajuanAcara $pengajuan)
    {
        $data = $request->validate([
            'judul' => 'sometimes|required|string|max:200',
            'kategori' => 'sometimes|required|in:formal,nonformal',
            'deskripsi' => 'sometimes|required|string|max:5000',
            'waktu_pelaksanaan' => 'sometimes|required|date',
            'lokasi' => 'sometimes|required|string|max:200',
        ]);
        return response()->json($this->layanan->ubah($pengajuan, $data));
    }

    /** Setujui -> langsung tayang. Boleh sekaligus mengirim hasil edit. */
    public function setujui(Request $request, PengajuanAcara $pengajuan)
    {
        $data = $request->validate([
            'judul' => 'sometimes|required|string|max:200',
            'kategori' => 'sometimes|required|in:formal,nonformal',
            'deskripsi' => 'sometimes|required|string|max:5000',
            'waktu_pelaksanaan' => 'sometimes|required|date|after:now',
            'lokasi' => 'sometimes|required|string|max:200',
            'catatan_admin' => 'nullable|string|max:1000',
        ]);
        abort_if(!isset($data['waktu_pelaksanaan']) && $pengajuan->waktu_pelaksanaan->lt(now()), 422,
            'Waktu pelaksanaan sudah lewat. Ubah waktunya terlebih dahulu.');

        $catatan = $data['catatan_admin'] ?? null;
        unset($data['catatan_admin']);

        $berita = $this->layanan->setujui($pengajuan, $request->attributes->get('admin'), $data, $catatan);
        return response()->json(['message' => 'Pengajuan disetujui dan berita ditayangkan.', 'berita' => $berita], 201);
    }

    public function tolak(Request $request, PengajuanAcara $pengajuan)
    {
        $data = $request->validate(['catatan_admin' => 'required|string|max:1000']);
        $this->layanan->tolak($pengajuan, $request->attributes->get('admin'), $data['catatan_admin']);
        return response()->json(['message' => 'Pengajuan ditolak.', 'pengajuan' => $pengajuan]);
    }
}
