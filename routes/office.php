<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Modul Office – middleware ['auth', 'role:office,owner']
|--------------------------------------------------------------------------
| Prefix URL /office, prefix nama route office.
|
| Nama route office.stok, office.pesanan, dan office.kas
| dipakai menu navigasi di config/agro.php.
*/

Route::middleware(['auth', 'role:office,owner'])
    ->prefix('office')
    ->name('office.')
    ->group(function () {

        // === Anggota 5: Stok Gudang (bahan, bahan masuk) ===

        Route::view('/stok', 'sementara', [
            'judul' => 'Stok Gudang'
        ])->name('stok');

        // === Anggota 4: Pesanan WA (CRUD Pesanan
        // + kas masuk otomatis lewat KasService) ===

        Route::view('/pesanan', 'sementara', [
            'judul' => 'Pesanan & Retur'
        ])->name('pesanan');

        // === Anggota 2: Retur Baglog
        // (Ganti Baglog Rusak) & Retur Jamur ===
        

        Route::get('/retur', [
            \App\Http\Controllers\Office\ReturController::class, 'index'
            ])->name('retur.index');
        Route::post('/retur', [
            \App\Http\Controllers\Office\ReturController::class, 'store'
            ])->name('retur.store');
        Route::patch('/retur/{retur}/selesai', [
            \App\Http\Controllers\Office\ReturController::class, 'selesai'
            ])->name('retur.selesai');
        Route::delete('/retur/{retur}', [
            \App\Http\Controllers\Office\ReturController::class, 'destroy'
            ])->name('retur.destroy');

        // === Anggota 5: Transaksi Kas (Uang Keluar) ===

        Route::view('/kas', 'sementara', [
            'judul' => 'Uang Keluar'
        ])->name('kas');

    });