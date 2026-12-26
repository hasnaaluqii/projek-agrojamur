<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('pesanan', function (Blueprint $table) {
            $table->id();

            $table->foreignId('id_pengguna')
                ->constrained('users')->restrictOnDelete();

            $table->dateTime('tanggal_pesan')->index();

            $table->string('nama_pembeli', 100);

            $table->decimal('jumlah_kg', 8, 2);

            $table->decimal('harga_per_kg', 14, 2);

            $table->decimal('total_harga', 14, 2);

            $table->enum('metode_kirim', [
                'Ambil Sendiri',
                'Gojek Grab',
                'Kirim Paket'
            ]);

            $table->enum('status_bayar', [
                'Lunas',
                'Belum'
            ])->default('Lunas')->index();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pesanan');
    }
};
