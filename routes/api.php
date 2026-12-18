<?php

use App\Http\Controllers\Admin\AuthAdminController;
use App\Http\Controllers\Admin\BeritaAdminController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\PengajuanAdminController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BeritaController;
use App\Http\Controllers\Api\InteraksiController;
use App\Http\Controllers\Api\NotifikasiController;
use App\Http\Controllers\Api\OrmawaController;
use App\Http\Controllers\Api\PengajuanController;
use Illuminate\Support\Facades\Route;

/* ---------- VIEWER (publik, tanpa login): hanya membaca ---------- */
Route::get('/ormawa', [OrmawaController::class, 'index']);
Route::get('/berita', [BeritaController::class, 'index']);
Route::get('/berita/{berita}', [BeritaController::class, 'show']);
Route::get('/berita/{berita}/komentar', [InteraksiController::class, 'daftarKomentar']);

/* ---------- Registrasi / login user (email kampus saja) ---------- */
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
Route::post('/email/resend', [AuthController::class, 'resendVerification'])->middleware('throttle:3,1');

/* ---------- USER: harus login + email terverifikasi ---------- */
Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::middleware(['aktif', 'role:user'])->group(function () {
        Route::get('/notifikasi', [NotifikasiController::class, 'index']);
        Route::post('/notifikasi/baca-semua', [NotifikasiController::class, 'bacaSemua']);
        Route::patch('/notifikasi/{notifikasi}/baca', [NotifikasiController::class, 'baca']);

        Route::post('/berita/{berita}/like', [InteraksiController::class, 'like']);
        Route::post('/berita/{berita}/komentar', [InteraksiController::class, 'komentar']);
        Route::post('/berita/{berita}/share', [InteraksiController::class, 'share']);
        Route::delete('/komentar/{interaksi}', [InteraksiController::class, 'hapusKomentar']);

        Route::apiResource('pengajuan', PengajuanController::class)
            ->parameters(['pengajuan' => 'pengajuan']);
    });
});

/* ---------- ADMIN: login username + password -> token Bearer ---------- */
Route::post('/admin/login', [AuthAdminController::class, 'login'])->middleware(['admin.ip', 'throttle:5,1']);

Route::middleware(['admin.ip', 'admin'])->prefix('admin')->group(function () {
    Route::post('/logout', [AuthAdminController::class, 'logout']);
    Route::get('/statistik', [DashboardController::class, 'statistik']);

    Route::get('/pengajuan', [PengajuanAdminController::class, 'index']);
    Route::get('/pengajuan/{pengajuan}', [PengajuanAdminController::class, 'show']);
    Route::put('/pengajuan/{pengajuan}', [PengajuanAdminController::class, 'update']);
    Route::post('/pengajuan/{pengajuan}/setujui', [PengajuanAdminController::class, 'setujui']);
    Route::post('/pengajuan/{pengajuan}/tolak', [PengajuanAdminController::class, 'tolak']);

    Route::get('/berita', [BeritaAdminController::class, 'index']);
    Route::put('/berita/{berita}', [BeritaAdminController::class, 'update']);
    Route::post('/berita/{berita}/arsipkan', [BeritaAdminController::class, 'arsipkan']);
    Route::post('/berita/{berita}/tayangkan', [BeritaAdminController::class, 'tayangkan']);
    Route::delete('/komentar/{interaksi}', [BeritaAdminController::class, 'hapusKomentar']);
});
