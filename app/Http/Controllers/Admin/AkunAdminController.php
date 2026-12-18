<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/** Proses 1.0 (sisi admin) - verifikasi akun ormawa non @unimal.ac.id. */
class AkunAdminController extends Controller
{
    public function index(Request $request)
    {
        $request->validate(['status' => 'nullable|in:menunggu,aktif,ditolak']);

        return User::with('ormawa:ormawa_id,nama_ormawa')
            ->selectRaw('users.*, (bukti_path IS NOT NULL) as ada_bukti')
            ->where('role', 'user')
            ->where('status_akun', $request->input('status', 'menunggu'))
            ->orderBy('created_at')
            ->paginate(15);
    }

    /** Melihat file bukti kepengurusan (disimpan privat). */
    public function bukti(User $user)
    {
        $path = $user->getRawOriginal('bukti_path');
        abort_if(!$path || !Storage::disk('local')->exists($path), 404, 'Bukti tidak ditemukan.');
        return response()->file(Storage::disk('local')->path($path));
    }

    public function setujui(Request $request, User $user)
    {
        return $this->putuskan($request, $user, 'aktif', false);
    }

    public function tolak(Request $request, User $user)
    {
        return $this->putuskan($request, $user, 'ditolak', true);
    }

    private function putuskan(Request $request, User $user, string $status, bool $catatanWajib)
    {
        abort_if($user->role !== 'user', 422, 'Hanya akun ormawa yang diverifikasi.');

        $data = $request->validate([
            'catatan_verifikasi' => [$catatanWajib ? 'required' : 'nullable', 'string'],
        ]);

        $user->status_akun = $status;
        $user->diverifikasi_oleh = $request->user()->user_id;
        $user->diverifikasi_pada = now();
        $user->catatan_verifikasi = $data['catatan_verifikasi'] ?? null;
        $user->save();

        return response()->json(['message' => "Akun ditandai {$status}.", 'user' => $user]);
    }
}
