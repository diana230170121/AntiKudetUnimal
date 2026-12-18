<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Berita;
use App\Models\PengajuanAcara;
use App\Models\User;
use App\Models\ViewLog;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function statistik()
    {
        return response()->json([
            'pengajuan' => PengajuanAcara::select('status', DB::raw('COUNT(*) as total'))->groupBy('status')->pluck('total', 'status'),
            'berita' => Berita::select('status', DB::raw('COUNT(*) as total'))->groupBy('status')->pluck('total', 'status'),
            'user_terverifikasi' => User::where('role', 'user')->whereNotNull('email_verified_at')->count(),
            'total_views' => (int) Berita::sum('jumlah_views'),
            'views_7_hari_terakhir' => ViewLog::where('dilihat_pada', '>=', now()->subDays(7))->count(),
            'berita_terpopuler' => Berita::orderByDesc('jumlah_views')->limit(5)
                ->get(['berita_id', 'judul', 'jumlah_views', 'status']),
        ]);
    }
}
