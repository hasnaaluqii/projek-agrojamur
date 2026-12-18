<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('pemakaian_bahan', function (Blueprint $table) {
            $table->id();

            $table->foreignId('id_produksi')
                ->constrained('produksi_harian')->restrictOnDelete();

            $table->foreignId('id_bahan')
                ->constrained('bahan')->restrictOnDelete();

            $table->foreignId('id_pengguna')
                ->constrained('users')->restrictOnDelete();

            $table->date('tanggal')->index();

            $table->decimal('jumlah_dipakai', 8, 2);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pemakaian_bahan');
    }
};