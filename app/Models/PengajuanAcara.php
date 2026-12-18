<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PengajuanAcara extends Model
{
    protected $table = 'pengajuan_acara';
    protected $primaryKey = 'pengajuan_id';
    public $timestamps = false;
    protected $guarded = ['pengajuan_id'];

    protected $casts = [
        'waktu_pelaksanaan' => 'datetime',
        'diajukan_pada' => 'datetime',
        'direview_pada' => 'datetime',
    ];

    public function user()      { return $this->belongsTo(User::class, 'user_id', 'user_id'); }
    public function ormawa()    { return $this->belongsTo(Ormawa::class, 'ormawa_id', 'ormawa_id'); }
    public function reviewer()  { return $this->belongsTo(User::class, 'direview_oleh', 'user_id'); }
    public function lampiran()  { return $this->hasMany(Lampiran::class, 'pengajuan_id', 'pengajuan_id'); }
    public function berita()    { return $this->hasOne(Berita::class, 'pengajuan_id', 'pengajuan_id'); }
}
