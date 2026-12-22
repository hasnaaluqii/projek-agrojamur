<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('pengecekan_kumbung', function (Blueprint $table) {
            $table->id();

            $table->foreignId('id_kumbung')
                ->constrained('kumbung')->restrictOnDelete();

            $table->foreignId('id_pengguna')
                ->constrained('users')->restrictOnDelete();

            $table->dateTime('waktu_cek')->index();

            $table->decimal('suhu_celsius', 4, 1);

            $table->decimal('kelembapan_persen', 5, 1);

            $table->boolean('sudah_disiram')->default(false);

            $table->dateTime('waktu_siram')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pengecekan_kumbung');
    }
};