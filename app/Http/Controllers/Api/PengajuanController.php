<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Lampiran;
use App\Models\Ormawa;
use App\Models\PengajuanAcara;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/** Pengajuan berita oleh user. Ormawa (UKM/Himpunan/BEM) dipilih saat mengajukan. */
class PengajuanController extends Controller
{
    private function milik(Request $request, PengajuanAcara $pengajuan): PengajuanAcara
    {
        abort_unless($pengajuan->user_id === $request->user()->user_id, 404);
        return $pengajuan;
    }

    public function index(Request $request)
    {
        $request->validate(['status' => 'nullable|in:diproses,diterima,ditolak', 'jenis' => 'nullable|in:UKM,Himpunan,BEM']);

        $query = PengajuanAcara::with(['lampiran', 'ormawa:ormawa_id,nama_ormawa,jenis'])
            ->where('user_id', $request->user()->user_id);

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }
        if ($request->filled('jenis')) {
            $query->whereHas('ormawa', fn ($o) => $o->where('jenis', $request->jenis));
        }
        return $query->orderByDesc('diajukan_pada')->paginate(10);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'ormawa_id' => 'required|integer|exists:ormawa,ormawa_id',
            'kategori' => 'required|in:formal,nonformal',
            'judul' => 'required|string|max:200',
            'deskripsi' => 'required|string|max:5000',
            'waktu_pelaksanaan' => 'required|date|after:now',
            'lokasi' => 'required|string|max:200',
            'poster' => 'required|file|mimes:jpg,jpeg,png,webp,pdf|max:4096',
        ]);
        $ormawa = Ormawa::findOrFail($data['ormawa_id']);

        $pengajuan = DB::transaction(function () use ($request, $data, $ormawa) {
            $p = PengajuanAcara::create([
                'user_id' => $request->user()->user_id,
                'ormawa_id' => $ormawa->ormawa_id,
                'judul' => $data['judul'],
                'kategori' => $data['kategori'],
                'deskripsi' => $data['deskripsi'],
                'waktu_pelaksanaan' => $data['waktu_pelaksanaan'],
                'lokasi' => $data['lokasi'],
                'status' => 'diproses',
            ]);
            Lampiran::create([
                'pengajuan_id' => $p->pengajuan_id,
                'file_path' => Storage::disk('public')->putFile('lampiran', $request->file('poster')),
                'tipe_file' => 'poster',
            ]);
            return $p;
        });

        return response()->json($pengajuan->load(['lampiran', 'ormawa']), 201);
    }

    public function show(Request $request, PengajuanAcara $pengajuan)
    {
        return response()->json($this->milik($request, $pengajuan)->load(['lampiran', 'ormawa', 'berita:berita_id,pengajuan_id,status']));
    }

    /** Hanya boleh selama masih 'diproses'. */
    public function update(Request $request, PengajuanAcara $pengajuan)
    {
        $this->milik($request, $pengajuan);
        abort_if($pengajuan->status !== 'diproses', 422, 'Pengajuan yang sudah direview tidak bisa diubah.');

        $data = $request->validate([
            'judul' => 'sometimes|required|string|max:200',
            'kategori' => 'sometimes|required|in:formal,nonformal',
            'deskripsi' => 'sometimes|required|string|max:5000',
            'waktu_pelaksanaan' => 'sometimes|required|date|after:now',
            'lokasi' => 'sometimes|required|string|max:200',
        ]);
        $pengajuan->update($data);
        return response()->json($pengajuan->load('lampiran'));
    }

    public function destroy(Request $request, PengajuanAcara $pengajuan)
    {
        $this->milik($request, $pengajuan);
        abort_if($pengajuan->status !== 'diproses', 422, 'Pengajuan yang sudah direview tidak bisa dihapus.');

        foreach ($pengajuan->lampiran as $l) {
            Storage::disk('public')->delete($l->file_path);
        }
        $pengajuan->delete();
        return response()->json(['message' => 'Pengajuan dihapus.']);
    }
}
