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

        // Semua perubahan stok lewat StokService (transaksi + lockForUpdate).
        Route::get('/stok', [
            \App\Http\Controllers\Office\BahanController::class, 'index'
            ])->name('stok');
        Route::get('/stok/riwayat', [
            \App\Http\Controllers\Office\BahanController::class, 'riwayat'
            ])->name('stok.riwayat');
        Route::post('/stok/masuk', [
            \App\Http\Controllers\Office\BahanController::class, 'storeMasuk'
            ])->name('stok.masuk.store');
        Route::get('/stok/masuk/{masuk}/edit', [
            \App\Http\Controllers\Office\BahanController::class, 'editMasuk'
            ])->name('stok.masuk.edit');
        Route::put('/stok/masuk/{masuk}', [
            \App\Http\Controllers\Office\BahanController::class, 'updateMasuk'
            ])->name('stok.masuk.update');
        Route::delete('/stok/masuk/{masuk}', [
            \App\Http\Controllers\Office\BahanController::class, 'destroyMasuk'
            ])->name('stok.masuk.destroy');
            
        // Pengaturan batas minimum & takaran per baglog: hanya Owner
        Route::middleware('role:owner')->group(function () {
            Route::get('/bahan/{bahan}/edit', [
                \App\Http\Controllers\Office\BahanController::class, 'edit'
                ])->name('bahan.edit');
            Route::put('/bahan/{bahan}', [
                \App\Http\Controllers\Office\BahanController::class, 'update'
                ])->name('bahan.update');
        });


        // === Anggota 4: Pesanan WA (CRUD Pesanan
        // + kas masuk otomatis lewat KasService) ===

        // /pesanan = layar "Pesanan & Retur" tab Pesanan WA (nama office.pesanan dipakai menu navigasi).
        // Route statis (riwayat, create) ditulis sebelum resource agar tidak tertangkap {pesanan}.
        Route::get('/pesanan', [\App\Http\Controllers\Office\PesananController::class, 'create'])->name('pesanan');
        Route::get('/pesanan/create', [\App\Http\Controllers\Office\PesananController::class, 'create'])->name('pesanan.create');
        Route::get('/pesanan/riwayat', [\App\Http\Controllers\Office\PesananController::class, 'index'])->name('pesanan.index');
        Route::patch('/pesanan/{pesanan}/lunas', [\App\Http\Controllers\Office\PesananController::class, 'lunas'])->name('pesanan.lunas');
        Route::resource('pesanan', \App\Http\Controllers\Office\PesananController::class)
            ->except(['index', 'create'])
            ->parameters(['pesanan' => 'pesanan']);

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

        // /kas = layar Catat Uang Keluar (nama office.kas dipakai menu). Office hanya transaksi Keluar.
        Route::get('/kas', [
            \App\Http\Controllers\Office\TransaksiKasController::class, 'create'
            ])->name('kas');
        Route::get('/kas/riwayat', [
            \App\Http\Controllers\Office\TransaksiKasController::class, 'index'
            ])->name('kas.index');
        Route::resource('kas', \App\Http\Controllers\Office\TransaksiKasController::class)
            ->only(['store', 'edit', 'update', 'destroy'])
            ->parameters(['kas' => 'kas']);
    });