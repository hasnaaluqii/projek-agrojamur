<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('sesi_kukusan', function (Blueprint $table) {
            $table->id();

            $table->foreignId('id_pengguna')
                ->constrained('users')->restrictOnDelete();

            $table->dateTime('waktu_mulai')->index();

            $table->dateTime('waktu_jeda')->nullable();

            $table->unsignedInteger('total_detik_jeda')->default(0);

            $table->dateTime('waktu_selesai')->nullable();

            $table->unsignedSmallInteger('durasi_target_menit')
                ->default(480);

            $table->enum('status', [
                'Berjalan',
                'Dijeda',
                'Selesai',
                'Dibatalkan'
            ])->default('Berjalan')->index();

            $table->text('catatan')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sesi_kukusan');
    }
};