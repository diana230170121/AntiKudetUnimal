<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Notifikasi extends Model
{
    protected $table = 'notifikasi';
    protected $primaryKey = 'notif_id';
    public $timestamps = false;
    protected $guarded = ['notif_id'];
    protected $casts = ['sudah_dibaca' => 'boolean', 'dikirim_pada' => 'datetime'];

    public function user()      { return $this->belongsTo(User::class, 'user_id', 'user_id'); }
    public function berita()    { return $this->belongsTo(Berita::class, 'berita_id', 'berita_id'); }
    public function pengajuan() { return $this->belongsTo(PengajuanAcara::class, 'pengajuan_id', 'pengajuan_id'); }
}
