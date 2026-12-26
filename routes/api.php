<?php

use App\Http\Controllers\Api\KaryawanApiController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| REST API (GET) – Agro Jamur Pabuaran
|--------------------------------------------------------------------------
|
| Prefix /api otomatis.
|
| Aplikasi memakai login SESSION (bukan token),
| sehingga API memakai middleware:
|
| ['web', 'auth', 'role:...']
|
| Semua request API dibalas JSON.
|
| Tamu        → 401
| Role salah  → 403
| ID tidak ada → 404
|
| Format respons:
| { success, message, data, meta }
*/

Route::name('api.')->group(function () {

// API Karyawan: hanya Owner.
Route::middleware(['web', 'auth', 'role:owner'])
    ->prefix('karyawan')
    ->name('karyawan.')
    ->group(function () {

        Route::get('/', [KaryawanApiController::class, 'index'])
            ->name('index');

        Route::get('/{karyawan}', [KaryawanApiController::class, 'show'])
            ->whereNumber('karyawan')
            ->name('show');
    });
    
    // === Anggota 1: Karyawan – role owner ===

    // (diisi Anggota 1 – Dita, commit fitur API Karyawan)

    // === Anggota 2: Produksi – role farm, owner ===
        Route::middleware(['web', 'auth', 'role:farm,owner'])->group(function () {
        Route::get('/produksi', [\App\Http\Controllers\Api\ProduksiApiController::class, 'index'])->name('produksi.index');
        Route::get('/produksi/{id}', [\App\Http\Controllers\Api\ProduksiApiController::class, 'show'])->name('produksi.show');
    });

    // === Anggota 3: Pengecekan Kumbung – role farm, owner ===

    Route::middleware(['web', 'auth', 'role:farm,owner'])->group(function () {
        Route::get('/pengecekan', [\App\Http\Controllers\Api\PengecekanApiController::class, 'index'])->name('pengecekan.index');
        Route::get('/pengecekan/{id}', [\App\Http\Controllers\Api\PengecekanApiController::class, 'show'])->name('pengecekan.show');
    });

    // === Anggota 4: Pesanan – role office, owner ===

        Route::middleware(['web', 'auth', 'role:office,owner'])->group(function () {
        Route::get('/pesanan', [\App\Http\Controllers\Api\PesananApiController::class, 'index'])->name('pesanan.index');
        Route::get('/pesanan/{id}', [\App\Http\Controllers\Api\PesananApiController::class, 'show'])->name('pesanan.show');
    });

    // === Anggota 5: Transaksi Kas
    // role office (hanya Keluar), owner ===

        Route::middleware(['web', 'auth', 'role:office,owner'])->group(function () {
        Route::get('/transaksi-kas', [\App\Http\Controllers\Api\TransaksiKasApiController::class, 'index'])->name('transaksi-kas.index');
        Route::get('/transaksi-kas/{id}', [\App\Http\Controllers\Api\TransaksiKasApiController::class, 'show'])->name('transaksi-kas.show');
    });
    
});