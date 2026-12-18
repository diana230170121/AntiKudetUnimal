<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Berita extends Model
{
    protected $table = 'berita';
    protected $primaryKey = 'berita_id';
    public $timestamps = false;
    protected $guarded = ['berita_id'];

    protected $casts = [
        'waktu_pelaksanaan' => 'datetime',
        'published_at' => 'datetime',
        'archived_at' => 'datetime',
    ];

    /**
     * Berita yang boleh dilihat publik: status tayang DAN waktu acara belum lewat.
     * Dipakai di semua tampilan, jadi berita yang sudah lewat langsung hilang
     * walaupun penjadwal (scheduler) belum sempat mengarsipkannya.
     */
    public function scopeTayang($q)
    {
        return $q->where('status', 'tayang')->where('waktu_pelaksanaan', '>=', now());
    }

    public function scopeJenisOrmawa($q, string $jenis)
    {
        return $q->whereHas('pengajuan.ormawa', fn ($o) => $o->where('jenis', $jenis));
    }

    public function sudahLewat(): bool
    {
        return $this->waktu_pelaksanaan->lt(now());
    }

    public function pengajuan() { return $this->belongsTo(PengajuanAcara::class, 'pengajuan_id', 'pengajuan_id'); }
    public function penulis()   { return $this->belongsTo(User::class, 'penulis_id', 'user_id'); }
    public function interaksi() { return $this->hasMany(Interaksi::class, 'berita_id', 'berita_id'); }
    public function viewLog()   { return $this->hasMany(ViewLog::class, 'berita_id', 'berita_id'); }
}
