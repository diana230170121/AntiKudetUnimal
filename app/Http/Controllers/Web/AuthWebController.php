<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

class AuthWebController extends Controller
{
    public function formLogin()
    {
        // admin yang sudah login langsung ke panelnya
        if (Auth::guard('admin')->check()) {
            return redirect()->route('admin.dashboard');
        }
        return view('auth.login');
    }

    public function login(Request $request)
    {
        // Satu kolom: "email kampus" (mahasiswa) atau "username" (admin). Nama lama 'email' tetap diterima.
        $request->merge(['identitas' => $request->input('identitas', $request->input('email'))]);
        $data = $request->validate(['identitas' => 'required|string|max:150', 'password' => 'required']);
        $identitas = strtolower(trim($data['identitas']));

        // Tanpa "@" = username admin
        if (!str_contains($identitas, '@')) {
            return $this->loginAdmin($request, $identitas, $data['password']);
        }

        $email = $identitas;
        $request->validate(['identitas' => 'email']);

        $user = User::where('email', $email)->first();
        if ($user && $user->role === 'admin') {
            return back()->withErrors(['identitas' => 'Admin login memakai username (bukan email) di kolom yang sama.'])->onlyInput('identitas');
        }

        // Selalu "ingat saya": cookie remember dipakai agar user otomatis login lagi
        // walau baru membuka web beberapa hari kemudian.
        if (!Auth::attempt(['email' => $email, 'password' => $data['password']], true)) {
            return back()->withErrors(['identitas' => 'Email/username atau password salah.'])->onlyInput('identitas');
        }

        if (!Auth::user()->hasVerifiedEmail() && User::autoVerifikasiAktif()) {
            Auth::user()->markEmailAsVerified();
        }

        if (!Auth::user()->hasVerifiedEmail()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            return back()
                ->withErrors(['identitas' => 'Email belum diverifikasi. Buka kotak masuk email Anda dan klik tautan verifikasi.'])
                ->with('tampilkan_kirim_ulang', true)
                ->onlyInput('identitas');
        }

        $request->session()->regenerate();
        return redirect()->intended(route('dashboard'));
    }

    /** Login admin lewat form yang sama (sesi guard "admin", terpisah dari sesi mahasiswa). */
    private function loginAdmin(Request $request, string $username, string $password)
    {
        $gagal = fn () => back()->withErrors(['identitas' => 'Email/username atau password salah.'])->onlyInput('identitas');

        $ipBoleh = config('antikudet.admin_ip');
        if ($ipBoleh && !in_array($request->ip(), $ipBoleh, true)) {
            return $gagal(); // IP tidak diizinkan: jawaban sama dengan password salah
        }

        if (!Auth::guard('admin')->attempt(['username' => $username, 'password' => $password, 'role' => 'admin'])) {
            return $gagal();
        }

        $request->session()->regenerate();
        return redirect()->intended(route('admin.dashboard'));
    }

    public function formDaftar()
    {
        return view('auth.daftar', ['domain' => User::daftarDomain()]);
    }

    public function daftar(Request $request)
    {
        $request->merge(['email' => strtolower(trim((string) $request->email))]);

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'email' => [
                'required', 'email:rfc', 'max:150',
                // hanya akun yang SUDAH verifikasi yang menghalangi pendaftaran ulang
                Rule::unique('users', 'email')->where(fn ($q) => $q->whereNotNull('email_verified_at')),
                function ($atribut, $nilai, $gagal) {
                    if (!User::emailDiizinkan($nilai)) {
                        $gagal('Pendaftaran hanya untuk email ' . User::daftarDomain() . '.');
                    }
                },
            ],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        // Percobaan daftar ulang oleh pemilik email yang sama (salah ketik / email verifikasi tidak masuk):
        // akun lama yang BELUM verifikasi tidak punya data apa pun, jadi dibuang dan diganti yang baru.
        User::where('email', $data['email'])->where('role', 'user')->whereNull('email_verified_at')->delete();

        $user = new User();
        $user->nama = $data['nama'];
        $user->email = $data['email'];
        $user->password = $data['password'];
        $user->role = 'user'; // peran tidak bisa dipilih dari form
        $user->save();

        if (User::autoVerifikasiAktif()) {
            $user->markEmailAsVerified();
            return redirect()->route('login')->with('sukses', 'Registrasi berhasil (mode lokal: email otomatis terverifikasi). Silakan login.');
        }

        $user->sendEmailVerificationNotification();

        return redirect()->route('login')->with('sukses',
            'Registrasi berhasil. Kami mengirim tautan verifikasi ke ' . $user->email
            . '. Klik tautan itu dulu, baru bisa login.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('berita.daftar');
    }

    public function statusAkun()
    {
        return view('auth.status', ['user' => Auth::user()]);
    }

    public function verifikasiEmail(Request $request, $id, $hash)
    {
        $user = User::findOrFail($id);

        if (!hash_equals(sha1($user->getEmailForVerification()), (string) $hash)) {
            abort(403, 'Tautan verifikasi tidak valid.');
        }
        if (!$user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
        }

        return redirect()->route(Auth::check() ? 'dashboard' : 'login')
            ->with('sukses', 'Email berhasil diverifikasi. Silakan login.');
    }

    /** Boleh dipakai tamu (akun belum bisa login sebelum verifikasi) maupun user yang sedang login. */
    public function kirimUlang(Request $request)
    {
        $email = $request->user()?->email ?? strtolower(trim((string) $request->input('email')));
        $user = $email ? User::where('email', $email)->where('role', 'user')->first() : null;

        if ($user && !$user->hasVerifiedEmail()) {
            $user->sendEmailVerificationNotification();
        }
        // Jawaban sama apa pun hasilnya, agar orang tidak bisa menebak email mana yang terdaftar.
        return back()->with('sukses', 'Jika email itu terdaftar dan belum terverifikasi, tautan verifikasi sudah dikirim ulang.');
    }
}
