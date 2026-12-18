<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Hanya admin yang sudah login yang boleh masuk.
 *  - Web  : sesi guard "admin" (login di /login, isi username + password).
 *  - API  : token Sanctum milik akun ber-role admin (POST /api/admin/login).
 * Admin yang login tersedia di $request->attributes->get('admin') (dipakai sebagai pencatat review).
 */
class AdminAkses
{
    public function handle(Request $request, Closure $next)
    {
        $api = $request->is('api/*') || $request->expectsJson();

        $admin = $api ? Auth::guard('sanctum')->user() : Auth::guard('admin')->user();

        if (!$admin) {
            return $api
                ? response()->json(['message' => 'Belum login sebagai admin.'], 401)
                : redirect()->guest(route('login'));
        }
        if ($admin->role !== 'admin') {
            return response()->json(['message' => 'Hanya admin yang boleh mengakses ini.'], 403);
        }

        $request->attributes->set('admin', $admin);
        $request->setUserResolver(fn () => $admin);
        return $next($request);
    }
}
