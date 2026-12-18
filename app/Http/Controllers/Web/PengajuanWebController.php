<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Lampiran;
use App\Models\Ormawa;
use App\Models\PengajuanAcara;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class PengajuanWebController extends Controller
{
    private function milik(Request $request, PengajuanAcara $pengajuan): PengajuanAcara
    {
        abort_unless($pengajuan->user_id === $request->user()->user_id, 404);
        return $pengajuan;
    }

    private function jenisValid(string $jenis): array
    {
        $j = config("antikudet.jenis.{$jenis}");
        abort_unless($j, 404);
        return $j;
    }

    /** Status semua pengajuan milik user: diproses / diterima / ditolak. */
    public function index(Request $request)
    {
        $query = PengajuanAcara::with('ormawa:ormawa_id,nama_ormawa,jenis')->where('user_id', $request->user()->user_id);
        if (in_array($request->status, ['diproses', 'diterima', 'ditolak'], true)) {
            $query->where('status', $request->status);
        }
        return view('pengajuan.index', ['pengajuan' => $query->orderByDesc('diajukan_pada')->paginate(10)->withQueryString()]);
    }

    /** Langkah 1: user klik "Pengajuan" -> muncul dropdown daftar UKM / Himpunan / BEM. */
    public function pilih(string $jenis)
    {
        $j = $this->jenisValid($jenis);
        return view('pengajuan.pilih', [
            'jenis' => $jenis,
            'label' => $j['label'],
            'ormawa' => Ormawa::jenis($j['kode'])->orderBy('ormawa_id')->get(),
        ]);
    }

    /** Langkah 2: pilih (mis.) Badminton -> langsung diarahkan ke template pengajuan. */
    public function create(string $jenis, Ormawa $ormawa)
    {
        $j = $this->jenisValid($jenis);
        abort_unless($ormawa->jenis === $j['kode'], 404);
        return view('pengajuan.create', ['jenis' => $jenis, 'label' => $j['label'], 'ormawa' => $ormawa]);
    }

    /** Langkah 3: kirim -> status langsung "diproses". */
    public function store(Request $request, string $jenis, Ormawa $ormawa)
    {
        $j = $this->jenisValid($jenis);
        abort_unless($ormawa->jenis === $j['kode'], 404);

        $data = $request->validate([
            'kategori' => 'required|in:formal,nonformal',                // Jenis Kegiatan
            'judul' => 'required|string|max:200',                        // Nama Kegiatan
            'deskripsi' => 'required|string|max:5000',                   // Deskripsi Kegiatan
            'waktu_pelaksanaan' => 'required|date|after:now',            // Waktu dan Tanggal
            'lokasi' => 'required|string|max:200',                       // Lokasi Acara
            'bukti_keanggotaan' => 'required|file|mimes:pdf,jpg,jpeg,png|max:4096',
            'poster' => 'required|file|mimes:jpg,jpeg,png,webp,pdf|max:4096', // Poster Kegiatan
        ]);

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
    'file_path' => Storage::disk('public')->putFile(
        'lampiran',
        $request->file('bukti_keanggotaan')
    ),
    'tipe_file' => 'sk',
]);
            Lampiran::create([
                'pengajuan_id' => $p->pengajuan_id,
                'file_path' => Storage::disk('public')->putFile('lampiran', $request->file('poster')),
                'tipe_file' => 'poster',
            ]);
            return $p;
        });

        return redirect()->route('pengajuan.lihat', $pengajuan)
            ->with('sukses', 'Pengajuan terkirim dengan status DIPROSES. Menunggu review admin.');
    }

    public function show(Request $request, PengajuanAcara $pengajuan)
    {
        $this->milik($request, $pengajuan)->load(['lampiran', 'ormawa', 'berita:berita_id,pengajuan_id,status']);
        return view('pengajuan.show', compact('pengajuan'));
    }

    public function destroy(Request $request, PengajuanAcara $pengajuan)
    {
        $this->milik($request, $pengajuan);
        if ($pengajuan->status !== 'diproses') {
            return back()->with('galat', 'Pengajuan yang sudah direview tidak bisa dihapus.');
        }
        foreach ($pengajuan->lampiran as $l) {
            Storage::disk('public')->delete($l->file_path);
        }
        $pengajuan->delete();
        return redirect()->route('pengajuan.saya')->with('sukses', 'Pengajuan dihapus.');
    }
}
