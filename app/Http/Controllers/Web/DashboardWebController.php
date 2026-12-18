<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Berita;
use App\Models\Ormawa;
use App\Models\PengajuanAcara;
use Illuminate\Http\Request;

/**
 * Dashboard user (mahasiswa). Tiga bagian: Unit Kegiatan Mahasiswa, Himpunan, BEM.
 * Tiap bagian punya: (1) berita yang sudah tayang, (2) pengajuan berita ke admin, (3) status pengajuan.
 */
class DashboardWebController extends Controller
{
    public function index(Request $request)
    {
        $uid = $request->user()->user_id;
        $bagian = [];

        foreach (config('antikudet.jenis') as $slug => $j) {
            $status = PengajuanAcara::where('user_id', $uid)
                ->whereHas('ormawa', fn ($o) => $o->where('jenis', $j['kode']))
                ->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

            $bagian[$slug] = $j + [
                'slug' => $slug,
                'berita' => Berita::tayang()->jenisOrmawa($j['kode'])->count(),
                'status' => $status,
            ];
        }

        return view('dashboard.index', compact('bagian'));
    }

    public function bagian(Request $request, string $jenis)
    {
        $j = config("antikudet.jenis.{$jenis}");
        abort_unless($j, 404);
        $uid = $request->user()->user_id;

        return view('dashboard.bagian', [
            'jenis' => $jenis,
            'label' => $j['label'],
            'berita' => Berita::with(['pengajuan.ormawa:ormawa_id,nama_ormawa', 'pengajuan.lampiran'])
                ->tayang()->jenisOrmawa($j['kode'])->orderBy('waktu_pelaksanaan')->paginate(10, ['*'], 'hal_berita'),
            'pengajuan' => PengajuanAcara::with('ormawa:ormawa_id,nama_ormawa')
                ->where('user_id', $uid)
                ->whereHas('ormawa', fn ($o) => $o->where('jenis', $j['kode']))
                ->orderByDesc('diajukan_pada')->paginate(10, ['*'], 'hal_status'),
        ]);
    }
}
