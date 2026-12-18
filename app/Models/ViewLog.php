<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ViewLog extends Model
{
    protected $table = 'view_log';
    protected $primaryKey = 'view_id';
    public $timestamps = false;
    protected $guarded = ['view_id'];
    protected $casts = ['dilihat_pada' => 'datetime'];
}
