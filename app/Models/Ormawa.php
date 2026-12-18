<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ormawa extends Model
{
    protected $table = 'ormawa';
    protected $primaryKey = 'ormawa_id';
    public $timestamps = false;
    protected $fillable = ['nama_ormawa', 'jenis', 'deskripsi'];

    /** Ormawa dikelompokkan: UKM / Himpunan / BEM. */
    public function scopeJenis($q, string $jenis)
    {
        return $q->where('jenis', $jenis);
    }

    public function pengajuan()
    {
        return $this->hasMany(PengajuanAcara::class, 'ormawa_id', 'ormawa_id');
    }
}
