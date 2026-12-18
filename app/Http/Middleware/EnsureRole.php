<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureRole
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $user = $request->user();
        if (!$user || !in_array($user->role, $roles, true)) {
            $pesan = 'Anda tidak memiliki akses ke fitur ini.';
            if ($request->is('api/*') || $request->expectsJson()) {
                return response()->json(['message' => $pesan], 403);
            }
            abort(403, $pesan);
        }
        return $next($request);
    }
}
