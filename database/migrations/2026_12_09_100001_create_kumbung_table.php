<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('kumbung', function (Blueprint $table) {
            $table->id();

            $table->string('nama_kumbung', 30)->unique();

            $table->date('tanggal_mulai_siklus')->nullable();

            $table->enum('status', ['Aktif', 'Kosong'])
                  ->default('Aktif');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kumbung');
    }
};