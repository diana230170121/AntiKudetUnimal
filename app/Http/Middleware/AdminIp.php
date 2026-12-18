<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Pagar opsional: bila ADMIN_IP_DIIZINKAN diisi, panel & halaman login admin hanya terbuka dari IP itu. */
class AdminIp
{
    public function handle(Request $request, Closure $next)
    {
        $ipBoleh = config('antikudet.admin_ip');
        if ($ipBoleh && !in_array($request->ip(), $ipBoleh, true)) {
            $pesan = 'Alamat IP Anda tidak diizinkan mengakses panel admin.';
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['message' => $pesan], 403);
            }
            abort(403, $pesan);
        }
        return $next($request);
    }
}
