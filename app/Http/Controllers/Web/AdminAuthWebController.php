<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** Login admin: USERNAME + password (bukan email, bukan lewat /login mahasiswa). */
class AdminAuthWebController extends Controller
{
    public function formLogin()
    {
        if (Auth::guard('admin')->check()) {
            return redirect()->route('admin.dashboard');
        }
        return redirect()->route('login'); // login admin kini satu halaman dengan mahasiswa
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string'],
        ]);

        $berhasil = Auth::guard('admin')->attempt([
            'username' => strtolower(trim($data['username'])),
            'password' => $data['password'],
            'role' => 'admin', // akun mahasiswa tidak mungkin lolos di sini
        ]);

        if (!$berhasil) {
            // Pesan sama untuk username salah / password salah (tidak membocorkan mana yang benar).
            return back()->withErrors(['username' => 'Username atau password salah.'])->onlyInput('username');
        }

        $request->session()->regenerate();
        return redirect()->intended(route('admin.dashboard'));
    }

    public function logout(Request $request)
    {
        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login')->with('sukses', 'Anda sudah logout dari panel admin.');
    }
}
