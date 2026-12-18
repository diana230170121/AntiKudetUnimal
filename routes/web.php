<?php

use App\Http\Controllers\Web\AdminAuthWebController;
use App\Http\Controllers\Web\AdminWebController;
use App\Http\Controllers\Web\AuthWebController;
use App\Http\Controllers\Web\BeritaWebController;
use App\Http\Controllers\Web\DashboardWebController;
use App\Http\Controllers\Web\NotifikasiWebController;
use App\Http\Controllers\Web\PengajuanWebController;
use App\Http\Controllers\Web\PushWebController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/berita');

/* ---------- VIEWER: pengunjung tanpa login, hanya melihat berita ---------- */
Route::get('/berita', [BeritaWebController::class, 'index'])->name('berita.daftar');
Route::get('/berita/{berita}', [BeritaWebController::class, 'show'])->name('berita.lihat');

/* ---------- Tamu: login / daftar (daftar hanya email @unimal.ac.id & @mhs.unimal.ac.id) ---------- */
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthWebController::class, 'formLogin'])->name('login');
    Route::post('/login', [AuthWebController::class, 'login'])->middleware('throttle:10,1')->name('login.proses');
    Route::get('/daftar', [AuthWebController::class, 'formDaftar'])->name('daftar');
    Route::post('/daftar', [AuthWebController::class, 'daftar'])->middleware('throttle:10,1')->name('daftar.proses');
});

// Tautan di email (signed URL). Nama 'verification.verify' dipakai Laravel.
Route::get('/email/verifikasi/{id}/{hash}', [AuthWebController::class, 'verifikasiEmail'])
    ->middleware('signed')->name('verification.verify');
Route::post('/email/kirim-ulang', [AuthWebController::class, 'kirimUlang'])
    ->middleware('throttle:3,1')->name('verifikasi.kirim');

/* ---------- USER (mahasiswa): wajib login ---------- */
Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthWebController::class, 'logout'])->name('logout');
    Route::get('/akun/status', [AuthWebController::class, 'statusAkun'])->name('akun.status');

    // Email harus sudah terverifikasi
    Route::middleware(['aktif', 'role:user'])->group(function () {
        Route::get('/dashboard', [DashboardWebController::class, 'index'])->name('dashboard');
        Route::get('/dashboard/{jenis}', [DashboardWebController::class, 'bagian'])
            ->whereIn('jenis', ['ukm', 'himpunan', 'bem'])->name('dashboard.bagian');

        // Pengajuan: pilih UKM/Himpunan/BEM (dropdown) -> isi template -> kirim (status: diproses)
        Route::whereIn('jenis', ['ukm', 'himpunan', 'bem'])->group(function () {
            Route::get('/dashboard/{jenis}/ajukan', [PengajuanWebController::class, 'pilih'])->name('pengajuan.pilih');
            Route::get('/dashboard/{jenis}/ajukan/{ormawa}', [PengajuanWebController::class, 'create'])->name('pengajuan.baru');
            Route::post('/dashboard/{jenis}/ajukan/{ormawa}', [PengajuanWebController::class, 'store'])
                ->middleware('throttle:20,1')->name('pengajuan.kirim');
        });

        // Status pengajuan: diproses / diterima / ditolak
        Route::get('/pengajuan', [PengajuanWebController::class, 'index'])->name('pengajuan.saya');
        Route::get('/pengajuan/{pengajuan}', [PengajuanWebController::class, 'show'])->name('pengajuan.lihat');
        Route::delete('/pengajuan/{pengajuan}', [PengajuanWebController::class, 'destroy'])->name('pengajuan.hapus');

        // Notifikasi (database + Web Push)
        Route::get('/notifikasi', [NotifikasiWebController::class, 'index'])->name('notifikasi.daftar');
        Route::post('/notifikasi/baca-semua', [NotifikasiWebController::class, 'bacaSemua'])->name('notifikasi.bacasemua');
        Route::post('/notifikasi/{notifikasi}/baca', [NotifikasiWebController::class, 'baca'])->name('notifikasi.baca');
        Route::post('/push/langganan', [PushWebController::class, 'simpan'])->name('push.simpan');
        Route::delete('/push/langganan', [PushWebController::class, 'hapus'])->name('push.hapus');

        // Interaksi berita
        Route::post('/berita/{berita}/like', [BeritaWebController::class, 'like'])->name('berita.like');
        Route::post('/berita/{berita}/komentar', [BeritaWebController::class, 'komentar'])->name('berita.komentar');
        Route::post('/berita/{berita}/share', [BeritaWebController::class, 'share'])->name('berita.share');
    });
});

/* ---------- ADMIN: login USERNAME + password ---------- */
Route::middleware('admin.ip')->prefix('admin')->group(function () {
    Route::get('/login', [AdminAuthWebController::class, 'formLogin'])->name('admin.login');
    Route::post('/login', [AdminAuthWebController::class, 'login'])->middleware('throttle:5,1')->name('admin.login.proses');
});

Route::middleware(['admin.ip', 'admin'])->prefix('admin')->group(function () {
    Route::post('/logout', [AdminAuthWebController::class, 'logout'])->name('admin.logout');
    Route::get('/', [AdminWebController::class, 'dashboard'])->name('admin.dashboard');

    Route::get('/pengajuan', [AdminWebController::class, 'pengajuan'])->name('admin.pengajuan');
    Route::get('/pengajuan/{pengajuan}', [AdminWebController::class, 'pengajuanLihat'])->name('admin.pengajuan.lihat');
    Route::post('/pengajuan/{pengajuan}/ubah', [AdminWebController::class, 'pengajuanUbah'])->name('admin.pengajuan.ubah');
    Route::post('/pengajuan/{pengajuan}/setujui', [AdminWebController::class, 'pengajuanSetujui'])->name('admin.pengajuan.setujui');
    Route::post('/pengajuan/{pengajuan}/tolak', [AdminWebController::class, 'pengajuanTolak'])->name('admin.pengajuan.tolak');

    Route::get('/berita', [AdminWebController::class, 'berita'])->name('admin.berita');
    Route::get('/berita/{berita}', [AdminWebController::class, 'beritaLihat'])->name('admin.berita.lihat');
    Route::post('/berita/{berita}/arsipkan', [AdminWebController::class, 'beritaArsipkan'])->name('admin.berita.arsipkan');
    Route::post('/berita/{berita}/tayangkan', [AdminWebController::class, 'beritaTayangkan'])->name('admin.berita.tayangkan');
});
