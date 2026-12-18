<?php

namespace App\Services;

use App\Models\Berita;
use App\Models\Notifikasi;
use App\Models\PengajuanAcara;
use App\Models\User;
use Illuminate\Support\Str;

/** Semua pembuatan notifikasi (database + Web Push) lewat sini. */
class NotifikasiService
{
    public function __construct(private PushService $push) {}

    /** Hanya user (mahasiswa) yang emailnya sudah terverifikasi yang mendapat notifikasi. Viewer/tamu tidak. */
    private function penerima()
    {
        return User::where('role', 'user')->whereNotNull('email_verified_at');
    }

    /** Berita baru tayang -> semua user. */
    public function beritaBaru(Berita $berita): void
    {
        $berita->loadMissing('pengajuan.ormawa');
        $pesan = 'Berita baru: ' . Str::limit($berita->judul, 80) . ' (' . ($berita->pengajuan->ormawa->nama_ormawa ?? '-') . ')';

        $ids = [];
        $this->penerima()->chunkById(500, function ($users) use ($berita, $pesan, &$ids) {
            $baris = $users->map(fn ($u) => [
                'user_id' => $u->user_id, 'berita_id' => $berita->berita_id, 'tipe' => 'baru',
                'pesan' => $pesan, 'sudah_dibaca' => 0, 'dikirim_pada' => now(),
            ])->all();
            Notifikasi::insertOrIgnore($baris);
            array_push($ids, ...$users->pluck('user_id')->all());
        }, 'user_id');

        $this->push->kirim($ids, [
            'title' => 'Berita baru di AntiKudet',
            'body' => $pesan,
            'url' => route('berita.lihat', $berita, false),
            'tag' => 'berita-' . $berita->berita_id,
        ]);
    }

    /** Hasil review pengajuan -> pengaju. */
    public function statusPengajuan(PengajuanAcara $p): void
    {
        $diterima = $p->status === 'diterima';
        $pesan = $diterima
            ? "Pengajuan \"{$p->judul}\" DITERIMA dan sudah ditayangkan."
            : "Pengajuan \"{$p->judul}\" DITOLAK." . ($p->catatan_admin ? " Alasan: {$p->catatan_admin}" : '');

        Notifikasi::create([
            'user_id' => $p->user_id,
            'berita_id' => $diterima ? optional($p->berita)->berita_id : null,
            'pengajuan_id' => $p->pengajuan_id,
            'tipe' => $diterima ? 'pengajuan_diterima' : 'pengajuan_ditolak',
            'pesan' => Str::limit($pesan, 250),
            'dikirim_pada' => now(),
        ]);

        $this->push->kirim([$p->user_id], [
            'title' => $diterima ? 'Pengajuan diterima' : 'Pengajuan ditolak',
            'body' => $pesan,
            'url' => route('pengajuan.lihat', $p, false),
            'tag' => 'pengajuan-' . $p->pengajuan_id,
        ]);
    }

    /**
     * Pengingat harian. Untuk tiap hari di config('antikudet.pengingat_hari') (7..0):
     * berita yang waktunya jatuh pada hari itu dikirimkan ke semua user yang belum pernah menerimanya.
     * Satu user = SATU push ringkasan per hari (tidak spam), walau banyak acara.
     * Karena memakai Push API + Service Worker, notifikasi sampai walau web tidak sedang dibuka.
     */
    public function pengingatHarian(): array
    {
        $hasil = ['notifikasi' => 0, 'push' => 0];
        $ringkasan = []; // user_id => [pesan, ...]

        foreach (config('antikudet.pengingat_hari') as $selisih) {
            $tipe = $selisih === 0 ? 'hari_H' : "H-{$selisih}";
            $awal = today()->addDays($selisih)->startOfDay();
            $akhir = $awal->copy()->endOfDay();

            $daftar = Berita::tayang()->whereBetween('waktu_pelaksanaan', [$awal, $akhir])->get();

            foreach ($daftar as $berita) {
                $label = $selisih === 0
                    ? 'Hari ini ' . $berita->waktu_pelaksanaan->format('H:i')
                    : "{$selisih} hari lagi";
                $pesan = Str::limit($berita->judul, 90) . " - {$label}";

                $this->penerima()
                    ->whereDoesntHave('notifikasi', fn ($n) => $n->where('berita_id', $berita->berita_id)->where('tipe', $tipe))
                    ->chunkById(500, function ($users) use ($berita, $tipe, $pesan, &$hasil, &$ringkasan) {
                        $baris = $users->map(fn ($u) => [
                            'user_id' => $u->user_id, 'berita_id' => $berita->berita_id, 'tipe' => $tipe,
                            'pesan' => $pesan, 'sudah_dibaca' => 0, 'dikirim_pada' => now(),
                        ])->all();
                        $hasil['notifikasi'] += Notifikasi::insertOrIgnore($baris);
                        foreach ($users as $u) {
                            $ringkasan[$u->user_id][] = $pesan;
                        }
                    }, 'user_id');
            }
        }

        foreach (collect($ringkasan)->groupBy(fn ($pesan) => md5(json_encode($pesan)), true) as $kelompok) {
            $pesan = $kelompok->first();
            $ids = $kelompok->keys()->all();
            $judul = count($pesan) === 1 ? 'Pengingat kegiatan' : count($pesan) . ' pengingat kegiatan';
            $isi = count($pesan) === 1 ? $pesan[0] : $pesan[0] . ' dan ' . (count($pesan) - 1) . ' lainnya';
            $hasil['push'] += $this->push->kirim($ids, [
                'title' => $judul, 'body' => $isi, 'url' => '/notifikasi', 'tag' => 'pengingat-' . today()->toDateString(),
            ]);
        }

        return $hasil;
    }
}
