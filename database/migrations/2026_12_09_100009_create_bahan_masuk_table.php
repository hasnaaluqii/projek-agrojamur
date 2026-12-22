<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('bahan_masuk', function (Blueprint $table) {
            $table->id();

            $table->foreignId('id_bahan')
                ->constrained('bahan')->restrictOnDelete();

            $table->foreignId('id_pengguna')
                ->constrained('users')->restrictOnDelete();

            $table->dateTime('tanggal_masuk')->index();

            $table->decimal('jumlah', 8, 2);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bahan_masuk');
    }
};