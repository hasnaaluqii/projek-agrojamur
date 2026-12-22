<?php

use App\Http\Controllers\AuthController;
use Illuminate\Support\Facades\Route;

// Beranda
Route::get('/', function () {
    return auth()->check()
        ? redirect()->route(auth()->user()->homeRoute())
        : redirect()->route('login');
})->name('home');

// === Anggota 1: Autentikasi ===
Route::middleware('guest')->group(function () {

    Route::get('/login', [AuthController::class, 'showLogin'])
        ->name('login');

    Route::post('/login', [AuthController::class, 'login'])
        ->name('login.store');

    Route::get('/lupa-sandi', [AuthController::class, 'lupaSandi'])
        ->name('password.lupa');
});

// Logout
Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// === Anggota 3: Profil & Akun ===
Route::view('/profil', 'sementara', [
    'judul' => 'Profil & Akun'
])
    ->middleware('auth')
    ->name('profil.edit');

// === Route per modul ===
require __DIR__.'/farm.php';
require __DIR__.'/office.php';
require __DIR__.'/owner.php';