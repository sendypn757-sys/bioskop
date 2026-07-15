<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BioskopController;
use App\Http\Controllers\Api\FilmController;
use App\Http\Controllers\Api\JadwalTayangController;
use App\Http\Controllers\Api\NotifikasiController;
use App\Http\Controllers\Api\PembayaranController;
use App\Http\Controllers\Api\PemesananController;
use App\Http\Controllers\Api\StudioController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes – Sistem Pembelian Tiket Bioskop
|--------------------------------------------------------------------------
| Prefix  : /api
| Auth    : Laravel Sanctum (Bearer Token)
| Role    : pelanggan | admin_bioskop | super_admin
|--------------------------------------------------------------------------
*/

// ── 1. AUTH (Publik) ─────────────────────────────────────────────────────────
Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);        // POST  /api/auth/register
    Route::post('/login',    [AuthController::class, 'login']);           // POST  /api/auth/login

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout',        [AuthController::class, 'logout']);         // POST  /api/auth/logout
        Route::get('/me',             [AuthController::class, 'me']);             // GET   /api/auth/me
        Route::put('/profile',        [AuthController::class, 'updateProfile']);  // PUT   /api/auth/profile
    });
});

// ── 2. FILM (Publik – baca | Admin – tulis) ───────────────────────────────────
Route::prefix('film')->group(function () {
    Route::get('/',              [FilmController::class, 'index']);          // GET  /api/film
    Route::get('/sedang-tayang', [FilmController::class, 'sedangTayang']);  // GET  /api/film/sedang-tayang
    Route::get('/{id}',          [FilmController::class, 'show']);          // GET  /api/film/{id}

    Route::middleware(['auth:sanctum', 'role:admin_bioskop,super_admin'])->group(function () {
        Route::post('/',       [FilmController::class, 'store']);    // POST   /api/film
        Route::put('/{id}',    [FilmController::class, 'update']);   // PUT    /api/film/{id}
        Route::delete('/{id}', [FilmController::class, 'destroy']);  // DELETE /api/film/{id}
    });
});

// ── 3. BIOSKOP (Publik – baca | Admin – tulis) ───────────────────────────────
Route::prefix('bioskop')->group(function () {
    Route::get('/kota',  [BioskopController::class, 'kotaList']);  // GET  /api/bioskop/kota
    Route::get('/',      [BioskopController::class, 'index']);     // GET  /api/bioskop
    Route::get('/{id}',  [BioskopController::class, 'show']);      // GET  /api/bioskop/{id}

    Route::middleware(['auth:sanctum', 'role:admin_bioskop,super_admin'])->group(function () {
        Route::post('/',       [BioskopController::class, 'store']);    // POST   /api/bioskop
        Route::put('/{id}',    [BioskopController::class, 'update']);   // PUT    /api/bioskop/{id}
        Route::delete('/{id}', [BioskopController::class, 'destroy']);  // DELETE /api/bioskop/{id}
    });
});

// ── 4. STUDIO (Publik – baca | Admin – tulis) ────────────────────────────────
Route::prefix('studio')->group(function () {
    Route::get('/',      [StudioController::class, 'index']);  // GET  /api/studio?bioskop_id=1
    Route::get('/{id}',  [StudioController::class, 'show']);   // GET  /api/studio/{id}

    Route::middleware(['auth:sanctum', 'role:admin_bioskop,super_admin'])->group(function () {
        Route::post('/',                          [StudioController::class, 'store']);         // POST   /api/studio
        Route::put('/{id}',                       [StudioController::class, 'update']);        // PUT    /api/studio/{id}
        Route::post('/{id}/generate-kursi',       [StudioController::class, 'generateKursi']); // POST   /api/studio/{id}/generate-kursi
    });
});

// ── 5. JADWAL TAYANG (Publik – baca | Admin – tulis) ─────────────────────────
Route::prefix('jadwal')->group(function () {
    Route::get('/',           [JadwalTayangController::class, 'index']);  // GET  /api/jadwal
    Route::get('/{id}',       [JadwalTayangController::class, 'show']);   // GET  /api/jadwal/{id}
    Route::get('/{id}/kursi', [JadwalTayangController::class, 'kursi']);  // GET  /api/jadwal/{id}/kursi

    Route::middleware(['auth:sanctum', 'role:admin_bioskop,super_admin'])->group(function () {
        Route::post('/',       [JadwalTayangController::class, 'store']);    // POST   /api/jadwal
        Route::delete('/{id}', [JadwalTayangController::class, 'destroy']); // DELETE /api/jadwal/{id}
    });
});

// ── 6. PEMESANAN (Pelanggan) ──────────────────────────────────────────────────
Route::prefix('pemesanan')->middleware('auth:sanctum')->group(function () {
    Route::get('/',                  [PemesananController::class, 'index']);   // GET   /api/pemesanan
    Route::post('/',                 [PemesananController::class, 'store']);   // POST  /api/pemesanan
    Route::get('/{id}',              [PemesananController::class, 'show']);    // GET   /api/pemesanan/{id}
    Route::post('/{id}/cancel',      [PemesananController::class, 'cancel']);  // POST  /api/pemesanan/{id}/cancel
    Route::get('/{id}/tiket',        [PemesananController::class, 'tiket']);   // GET   /api/pemesanan/{id}/tiket
});

// ── 7. PEMBAYARAN ─────────────────────────────────────────────────────────────
Route::prefix('pembayaran')->middleware('auth:sanctum')->group(function () {
    Route::get('/{pemesanan_id}', [PembayaranController::class, 'show']);        // GET  /api/pembayaran/{pemesanan_id}
    Route::post('/konfirmasi',    [PembayaranController::class, 'konfirmasi']);  // POST /api/pembayaran/konfirmasi

    Route::middleware('role:admin_bioskop,super_admin')->group(function () {
        Route::get('/laporan', [PembayaranController::class, 'laporan']);         // GET  /api/pembayaran/laporan
    });
});

// ── 8. NOTIFIKASI (Pelanggan) ─────────────────────────────────────────────────
Route::prefix('notifikasi')->middleware('auth:sanctum')->group(function () {
    Route::get('/',              [NotifikasiController::class, 'index']);       // GET    /api/notifikasi
    Route::post('/read-all',     [NotifikasiController::class, 'markAllRead']); // POST   /api/notifikasi/read-all
    Route::post('/{id}/read',    [NotifikasiController::class, 'markRead']);   // POST   /api/notifikasi/{id}/read
    Route::delete('/{id}',       [NotifikasiController::class, 'destroy']);    // DELETE /api/notifikasi/{id}
});
