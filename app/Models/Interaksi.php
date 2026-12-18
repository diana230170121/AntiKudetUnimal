<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Interaksi extends Model
{
    protected $table = 'interaksi';
    protected $primaryKey = 'interaksi_id';
    public $timestamps = false;
    protected $guarded = ['interaksi_id'];
    protected $casts = ['created_at' => 'datetime'];

    public function user()   { return $this->belongsTo(User::class, 'user_id', 'user_id'); }
    public function berita() { return $this->belongsTo(Berita::class, 'berita_id', 'berita_id'); }
}
