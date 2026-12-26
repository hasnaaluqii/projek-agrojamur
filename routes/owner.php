<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Modul Owner – middleware ['auth', 'role:owner']
|--------------------------------------------------------------------------
| Prefix URL /owner, prefix nama route owner.
|
| Nama route owner.dashboard, owner.farm, dan owner.kantor
| dipakai menu navigasi di config/agro.php.
*/

Route::middleware(['auth', 'role:owner'])
    ->prefix('owner')
    ->name('owner.')
    ->group(function () {

        // === Anggota 5: Dashboard Untung ===

        Route::view('/', 'sementara', [
            'judul' => 'Dashboard Untung'
        ])->name('dashboard');

        // === Anggota 2: Pantau Farm ===

            Route::get('/pantau-farm', [
                \App\Http\Controllers\Owner\PantauFarmController::class, 'index'
                ])->name('farm');
                
        // === Anggota 4: Pantau Office,
        // Laporan PDF & Versi Cetak ===

        Route::view('/pantau-kantor', 'sementara', [
            'judul' => 'Pantau Office'
        ])->name('kantor');

        // === Anggota 1: Kelola Karyawan ===

        Route::view('/karyawan', 'sementara', [
            'judul' => 'Kelola Karyawan'
        ])->name('karyawan.index');

    });