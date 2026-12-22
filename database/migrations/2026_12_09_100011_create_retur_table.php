<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('retur', function (Blueprint $table) {
            $table->id();

            $table->foreignId('id_pengguna')
                ->constrained('users')->restrictOnDelete();

            // Terisi hanya untuk retur Jamur dari pembeli
            $table->foreignId('id_pesanan')
                ->nullable()
                ->constrained('pesanan')
                ->restrictOnDelete();

            $table->dateTime('tanggal_retur')->index();

            $table->string('nama_pelanggan', 100);

            $table->enum('jenis_retur', [
                'Baglog',
                'Jamur'
            ]);

            $table->decimal('jumlah', 8, 2);

            $table->enum('status', [
                'Diproses',
                'Selesai'
            ])->default('Diproses');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('retur');
    }
};