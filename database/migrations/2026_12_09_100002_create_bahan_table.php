<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('bahan', function (Blueprint $table) {
            $table->id();

            $table->string('nama_bahan', 60)->unique();

            $table->enum('satuan', ['Kg', 'Botol', 'Pak']);

            $table->decimal('stok_saat_ini', 8, 2)->default(0);

            $table->decimal('batas_minimum', 8, 2)->default(0);

            // Takaran pemakaian per 1 baglog
            // Data awal seeder, dapat diubah Owner
            $table->decimal('takaran_per_baglog', 8, 2)->default(0);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bahan');
    }
};