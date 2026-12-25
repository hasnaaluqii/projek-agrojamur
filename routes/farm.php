<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Modul Farm – middleware ['auth', 'role:farm,owner']
|--------------------------------------------------------------------------
| Prefix URL /farm, prefix nama route farm.
|
| Nama route farm.panen, farm.suhu, dan farm.perawatan
| dipakai menu navigasi di config/agro.php.
*/

Route::middleware(['auth', 'role:farm,owner'])
    ->prefix('farm')
    ->name('farm.')
    ->group(function () {

        // === Anggota 2: Produksi Harian (Baglog & Panen) ===

        // (nama class ditulis lengkap agar blok ini tidak bentrok dengan baris `use` anggota lain)

        // Layar "Baglog & Panen" = form tambah produksi (menu navigasi memakai nama farm.panen)
        Route::get('/panen', [\App\Http\Controllers\Farm\ProduksiController::class, 'create'])->name('panen');

        // CRUD Produksi Harian (stok bahan dipotong/dikembalikan lewat StokService)
        Route::get('/produksi/create', [\App\Http\Controllers\Farm\ProduksiController::class, 'create'])->name('produksi.create');
        Route::resource('produksi', \App\Http\Controllers\Farm\ProduksiController::class)
            ->except(['create', 'show'])
            ->parameters(['produksi' => 'produksi']);

        // === Anggota 3: Pengecekan Kumbung, Timer Kukusan,
        // Checklist Perawatan ===

        Route::view('/suhu', 'sementara', [
            'judul' => 'Suhu & Siram'
        ])->name('suhu');

        Route::view('/perawatan', 'sementara', [
            'judul' => 'Perawatan'
        ])->name('perawatan');

    });