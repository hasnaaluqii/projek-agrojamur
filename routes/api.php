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

    // (diisi Anggota 3 – Hasna)

    // === Anggota 4: Pesanan – role office, owner ===

    // (diisi Anggota 4 – Anne)

    // === Anggota 5: Transaksi Kas
    // role office (hanya Keluar), owner ===

    // (diisi Anggota 5 – Wildan)

});
