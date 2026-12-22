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

        Route::view('/panen', 'sementara', [
            'judul' => 'Baglog & Panen'
        ])->name('panen');

        // === Anggota 3: Pengecekan Kumbung, Timer Kukusan,
        // Checklist Perawatan ===

        Route::view('/suhu', 'sementara', [
            'judul' => 'Suhu & Siram'
        ])->name('suhu');

        Route::view('/perawatan', 'sementara', [
            'judul' => 'Perawatan'
        ])->name('perawatan');

    });