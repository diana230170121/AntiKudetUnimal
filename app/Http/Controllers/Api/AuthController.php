<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class AuthController extends Controller
{
    /**
     * Registrasi user (mahasiswa). Hanya email @unimal.ac.id / @mhs.unimal.ac.id.
     * Token BARU diberikan saat login, setelah email diverifikasi lewat tautan di inbox.
     */
    public function register(Request $request)
    {
        $request->merge(['email' => strtolower(trim((string) $request->email))]);

        $data = $request->validate([
            'nama' => ['required', 'string', 'max:100'],
            'email' => [
                'required', 'email:rfc', 'max:150',
                Rule::unique('users', 'email')->where(fn ($q) => $q->whereNotNull('email_verified_at')),
                function ($atribut, $nilai, $gagal) {
                    if (!User::emailDiizinkan($nilai)) {
                        $gagal('Pendaftaran hanya untuk email ' . User::daftarDomain() . '.');
                    }
                },
            ],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        User::where('email', $data['email'])->where('role', 'user')->whereNull('email_verified_at')->delete();

        $user = new User();
        $user->nama = $data['nama'];
        $user->email = $data['email'];
        $user->password = $data['password'];
        $user->role = 'user';
        $user->save();
        if (User::autoVerifikasiAktif()) {
            $user->markEmailAsVerified();
            return response()->json(['message' => 'Registrasi berhasil (mode lokal: email otomatis terverifikasi). Silakan login.'], 201);
        }
        $user->sendEmailVerificationNotification();

        return response()->json([
            'message' => 'Registrasi berhasil. Klik tautan verifikasi yang dikirim ke email Anda, lalu login.',
        ], 201);
    }

    public function login(Request $request)
    {
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        $user = User::where('email', strtolower(trim($data['email'])))->where('role', 'user')->first();
        if (!$user || !Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'Email atau password salah.'], 401);
        }
        if (!$user->hasVerifiedEmail() && User::autoVerifikasiAktif()) {
            $user->markEmailAsVerified();
        }
        if (!$user->hasVerifiedEmail()) {
            return response()->json(['message' => 'Email belum diverifikasi.', 'code' => 'email_belum_verifikasi'], 403);
        }

        return response()->json(['token' => $user->createToken('api')->plainTextToken, 'user' => $user]);
    }

    public function me(Request $request)
    {
        return response()->json(['user' => $request->user(), 'email_terverifikasi' => $request->user()->hasVerifiedEmail()]);
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();
        return response()->json(['message' => 'Berhasil logout.']);
    }

    /** Kirim ulang tautan verifikasi (publik; jawaban selalu sama agar email tidak bisa ditebak). */
    public function resendVerification(Request $request)
    {
        $email = strtolower(trim((string) $request->input('email')));
        $user = $email ? User::where('email', $email)->where('role', 'user')->first() : null;
        if ($user && !$user->hasVerifiedEmail()) {
            $user->sendEmailVerificationNotification();
        }
        return response()->json(['message' => 'Jika email terdaftar dan belum terverifikasi, tautan dikirim ulang.']);
    }
}
