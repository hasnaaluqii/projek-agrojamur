<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Entitas PENGGUNA (ERD Final v4) memakai tabel bawaan Laravel `users`.
 * Tabel teknis bawaan (password_reset_tokens, sessions) tidak dibuat karena
 * tidak ada di ERD: sesi memakai driver file dan tidak ada reset via email.
 */
return new class extends Migration {
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();

            $table->foreignId('didaftarkan_oleh')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->string('nama_lengkap', 100);
            $table->string('username', 50)->unique();
            $table->string('password');
            $table->string('no_whatsapp', 15)->unique();

            $table->enum('divisi', [
                'owner',
                'farm',
                'office'
            ])->index();

            $table->string('jabatan', 50);
            $table->string('foto_profil')->nullable();

            $table->boolean('status_aktif')
                ->default(true)
                ->index();

            $table->rememberToken();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};