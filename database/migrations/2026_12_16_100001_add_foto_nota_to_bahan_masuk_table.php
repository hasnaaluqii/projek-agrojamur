<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Revisi Anggota 5: foto nota pembelian pada bahan masuk (opsional).
 * Berisi path relatif di disk "public" (storage/app/public/nota/<nama-acak>.jpg).
 * Perubahan ERD: BAHAN_MASUK + fotoNota (string, nullable).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('bahan_masuk', function (Blueprint $table) {
            $table->string('foto_nota')->nullable()->after('jumlah');
        });
    }

    public function down(): void
    {
        Schema::table('bahan_masuk', function (Blueprint $table) {
            $table->dropColumn('foto_nota');
        });
    }
};