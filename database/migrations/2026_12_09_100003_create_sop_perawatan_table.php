<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('sop_perawatan', function (Blueprint $table) {
            $table->id();

            $table->string('nama_sop', 80);

            $table->string('deskripsi');

            $table->string('jadwal', 80);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sop_perawatan');
    }
};