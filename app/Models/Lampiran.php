<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

class Lampiran extends Model
{
    protected $table = 'lampiran';
    protected $primaryKey = 'lampiran_id';
    public $timestamps = false;
    protected $guarded = ['lampiran_id'];
    protected $appends = ['url'];

    public function getUrlAttribute(): string
    {
        return Storage::disk('public')->url($this->file_path);
    }

    public function pengajuan()
    {
        return $this->belongsTo(PengajuanAcara::class, 'pengajuan_id', 'pengajuan_id');
    }
}
