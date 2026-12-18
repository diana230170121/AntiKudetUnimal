<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

/** Login admin untuk API: username + password -> token Sanctum (kirim sebagai "Authorization: Bearer ..."). */
class AuthAdminController extends Controller
{
    public function login(Request $request)
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string'],
        ]);

        $admin = User::where('username', strtolower(trim($data['username'])))->where('role', 'admin')->first();
        if (!$admin || !Hash::check($data['password'], $admin->password)) {
            return response()->json(['message' => 'Username atau password salah.'], 401);
        }

        return response()->json([
            'token' => $admin->createToken('admin')->plainTextToken,
            'admin' => $admin->only(['user_id', 'nama', 'username']),
        ]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Berhasil logout.']);
    }
}
