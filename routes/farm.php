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

        Route::get('/suhu', [\App\Http\Controllers\Farm\PengecekanKumbungController::class, 'create'])->name('suhu');

        Route::get('/pengecekan/create', [\App\Http\Controllers\Farm\PengecekanKumbungController::class, 'create'])->name('pengecekan.create');
        Route::patch('/pengecekan/{pengecekan}/siram', [\App\Http\Controllers\Farm\PengecekanKumbungController::class, 'siram'])->name('pengecekan.siram');
        Route::resource('pengecekan', \App\Http\Controllers\Farm\PengecekanKumbungController::class)
            ->except(['create', 'show'])
            ->parameters(['pengecekan' => 'pengecekan']);

        Route::prefix('kukusan')->name('kukusan.')
            ->controller(\App\Http\Controllers\Farm\SesiKukusanController::class)
            ->group(function () {
                Route::get('/', 'index')->name('index');
                Route::get('/status', 'status')->name('status');
                Route::post('/mulai', 'mulai')->name('mulai');
                Route::post('/{sesi}/jeda', 'jeda')->name('jeda');
                Route::post('/{sesi}/lanjut', 'lanjut')->name('lanjut');
                Route::post('/{sesi}/reset', 'reset')->name('reset');
                Route::post('/{sesi}/selesai', 'selesai')->name('selesai');
            });

        Route::get('/perawatan', [\App\Http\Controllers\Farm\ChecklistPerawatanController::class, 'index'])->name('perawatan');
        Route::post('/perawatan', [\App\Http\Controllers\Farm\ChecklistPerawatanController::class, 'store'])->name('perawatan.store');

    });