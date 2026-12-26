<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('transaksi_kas', function (Blueprint $table) {
            $table->id();

            $table->foreignId('id_pengguna')
                ->constrained('users')->restrictOnDelete();

            // Satu pesanan hanya boleh punya satu baris kas masuk
            $table->foreignId('id_pesanan')
                ->nullable()
                ->unique()
                ->constrained('pesanan')
                ->restrictOnDelete();

            $table->foreignId('id_bahan_masuk')
                ->nullable()
                ->constrained('bahan_masuk')
                ->restrictOnDelete();

            $table->dateTime('waktu_transaksi')->index();

            $table->enum('jenis_arus', [
                'Masuk',
                'Keluar'
            ])->index();

            $table->string('kategori', 50)->index();

            $table->decimal('nominal', 14, 2);

            $table->string('keterangan')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transaksi_kas');
    }
};