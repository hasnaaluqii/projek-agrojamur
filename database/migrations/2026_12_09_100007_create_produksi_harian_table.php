<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('produksi_harian', function (Blueprint $table) {
            $table->id();

            $table->foreignId('id_pengguna')
                ->constrained('users')->restrictOnDelete();

            $table->date('tanggal')->index();

            $table->unsignedInteger('jumlah_baglog_baru')->default(0);

            $table->unsignedInteger('jumlah_baglog_rusak')->default(0);

            $table->decimal('berat_panen_kg', 8, 2)->default(0);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('produksi_harian');
    }
};