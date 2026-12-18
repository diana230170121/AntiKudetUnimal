<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PushLangganan extends Model
{
    protected $table = 'push_langganan';
    protected $primaryKey = 'push_id';
    protected $guarded = ['push_id'];
    protected $hidden = ['p256dh', 'auth_token'];

    public static function hash(string $endpoint): string
    {
        return hash('sha256', $endpoint);
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'user_id');
    }
}
