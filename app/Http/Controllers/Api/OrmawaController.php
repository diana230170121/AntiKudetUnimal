<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Ormawa;
use Illuminate\Http\Request;

class OrmawaController extends Controller
{
    /** Daftar UKM / Himpunan / BEM untuk dropdown pengajuan. Filter: ?jenis=UKM|Himpunan|BEM */
    public function index(Request $request)
    {
        $request->validate(['jenis' => 'nullable|in:UKM,Himpunan,BEM']);

        $query = Ormawa::orderBy('jenis')->orderBy('ormawa_id');
        if ($request->filled('jenis')) {
            $query->where('jenis', $request->jenis);
        }
        return response()->json($query->get());
    }
}
