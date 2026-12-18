<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Fitur user hanya terbuka jika EMAIL SUDAH DIVERIFIKASI (bukti email itu asli & milik sendiri). */
class EnsureAccountActive
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if ($user && $user->hasVerifiedEmail()) {
            return $next($request);
        }

        $pesan = 'Email belum diverifikasi. Klik tautan verifikasi yang dikirim ke email Anda.';
        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json(['message' => $pesan, 'code' => 'email_belum_verifikasi'], 403);
        }
        return redirect()->route('akun.status')->with('galat', $pesan);
    }
}
