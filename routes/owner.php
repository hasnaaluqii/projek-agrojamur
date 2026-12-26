<?php

use App\Http\Controllers\Owner\KaryawanController;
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

            Route::get('/', [
                \App\Http\Controllers\Owner\DashboardController::class, 'index'
                ])->name('dashboard');
 

        // === Anggota 2: Pantau Farm ===

            Route::get('/pantau-farm', [
                \App\Http\Controllers\Owner\PantauFarmController::class, 'index'
                ])->name('farm');
                
        // === Anggota 4: Pantau Office,
        // Laporan PDF & Versi Cetak ===

        Route::get('/pantau-kantor', [\App\Http\Controllers\Owner\PantauKantorController::class, 'index'])->name('kantor');
        Route::get('/laporan', [\App\Http\Controllers\Owner\LaporanController::class, 'index'])->name('laporan.index');
        Route::get('/laporan/pdf', [\App\Http\Controllers\Owner\LaporanController::class, 'pdf'])->name('laporan.pdf');
        Route::get('/laporan/cetak', [\App\Http\Controllers\Owner\LaporanController::class, 'cetak'])->name('laporan.cetak');

        // === Anggota 1: Kelola Karyawan ===

        Route::get('/karyawan',
         [KaryawanController::class, 'index']
        )->name('karyawan.index');

        Route::get('/karyawan/tambah', [KaryawanController::class, 'create'])
         ->name('karyawan.create');

        Route::post('/karyawan', [KaryawanController::class, 'store'])
         ->name('karyawan.store');

        Route::get('/karyawan/{karyawan}/edit', [KaryawanController::class, 'edit'])
         ->name('karyawan.edit');

        Route::put('/karyawan/{karyawan}', [KaryawanController::class, 'update'])
        ->name('karyawan.update');

        // Mengaktifkan atau menonaktifkan akun karyawan.
        Route::patch(
            '/karyawan/{karyawan}/status',
            [KaryawanController::class, 'toggleStatus']
        )->name('karyawan.status');

        // Reset password karyawan.
        Route::post(
            '/karyawan/{karyawan}/reset-password',
            [KaryawanController::class, 'resetPassword']
        )->name('karyawan.reset-password');

    });