<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Laravel\Sanctum\HasApiTokens;

/**
 * Peran:
 *  - admin : pengelola. Login di /login dengan USERNAME + password (kolom username).
 *  - user  : mahasiswa, login dengan email @unimal.ac.id / @mhs.unimal.ac.id.
 *  - (viewer = pengunjung tanpa akun, tidak tersimpan di database)
 */
class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, Notifiable;

    protected $table = 'users';
    protected $primaryKey = 'user_id';
    protected $guarded = ['user_id'];
    protected $hidden = ['password', 'remember_token'];
    protected $attributes = ['role' => 'user'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /** Email harus berakhiran PERSIS salah satu domain di config('antikudet.domain_email'). */
    public static function emailDiizinkan(string $email): bool
    {
        $domain = Str::afterLast(strtolower(trim($email)), '@');
        return in_array($domain, config('antikudet.domain_email'), true);
    }

    /** Mode lokal tanpa email: hanya aktif bila AUTO_VERIFIKASI_EMAIL=true dan APP_ENV=local. */
    public static function autoVerifikasiAktif(): bool
    {
        return config('antikudet.auto_verifikasi') && app()->environment('local');
    }

    public static function daftarDomain(): string
    {
        return collect(config('antikudet.domain_email'))->map(fn ($d) => '@' . $d)->join(' atau ');
    }

    /** Admin pertama (dipakai sebagai penulis bawaan, mis. di seeder/tes). Akun cadangan ini tanpa username, jadi tidak bisa login. */
    public static function admin(): self
    {
        return static::where('role', 'admin')->orderBy('user_id')->firstOr(function () {
            $a = new static();
            $a->nama = 'Admin AntiKudet';
            $a->email = 'admin@unimal.ac.id';
            $a->password = Str::random(40);
            $a->role = 'admin';
            $a->email_verified_at = now();
            $a->save();
            return $a;
        });
    }

    protected static function booted(): void
    {
        static::saving(function (User $u) {
            $u->email = strtolower(trim($u->email));
        });

        static::updating(function (User $u) {
            if ($u->isDirty('email')) {
                $u->email_verified_at = null; // ganti email -> verifikasi ulang
            }
        });
    }

    public function pengajuan()
    {
        return $this->hasMany(PengajuanAcara::class, 'user_id', 'user_id');
    }

    public function notifikasi()
    {
        return $this->hasMany(Notifikasi::class, 'user_id', 'user_id');
    }

    public function pushLangganan()
    {
        return $this->hasMany(PushLangganan::class, 'user_id', 'user_id');
    }
}
