<?php

namespace App\Services;

use App\Models\Berita;
use App\Models\PengajuanAcara;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Alur review pengajuan oleh admin. Dipakai bersama oleh controller Web dan API. */
class PengajuanService
{
    public function __construct(private NotifikasiService $notifikasi) {}

    /** Edit data pengajuan (selama masih diproses). */
    public function ubah(PengajuanAcara $p, array $data): PengajuanAcara
    {
        abort_if($p->status !== 'diproses', 422, 'Pengajuan sudah direview.');
        $p->update($data);
        return $p;
    }

    /**
     * Setujui = otomatis jadi berita yang LANGSUNG TAYANG. Isi berita = deskripsi pengajuan.
     * $data (opsional) berisi hasil edit admin: judul, kategori, deskripsi, waktu_pelaksanaan, lokasi.
     */
    public function setujui(PengajuanAcara $p, User $admin, array $data = [], ?string $catatan = null): Berita
    {
        abort_if($p->status !== 'diproses', 422, 'Pengajuan sudah direview.');

        $berita = DB::transaction(function () use ($p, $admin, $data, $catatan) {
            if ($data) {
                $p->fill($data);
            }
            $p->fill([
                'status' => 'diterima',
                'direview_oleh' => $admin->user_id,
                'direview_pada' => now(),
                'catatan_admin' => $catatan,
            ])->save();

            return Berita::create([
                'pengajuan_id' => $p->pengajuan_id,
                'penulis_id' => $admin->user_id,
                'judul' => $p->judul,
                'isi' => $p->deskripsi,
                'kategori' => $p->kategori,
                'waktu_pelaksanaan' => $p->waktu_pelaksanaan,
                'status' => 'tayang',
                'published_at' => now(),
            ]);
        });

        $p->setRelation('berita', $berita);
        $this->notifikasi->statusPengajuan($p);
        $this->notifikasi->beritaBaru($berita);

        return $berita;
    }

    public function tolak(PengajuanAcara $p, User $admin, string $alasan): PengajuanAcara
    {
        abort_if($p->status !== 'diproses', 422, 'Pengajuan sudah direview.');

        $p->update([
            'status' => 'ditolak',
            'direview_oleh' => $admin->user_id,
            'direview_pada' => now(),
            'catatan_admin' => $alasan,
        ]);

        $this->notifikasi->statusPengajuan($p);
        return $p;
    }
}
