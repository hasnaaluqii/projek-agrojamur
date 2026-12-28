<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Isi foto nota dan foto profil. Disimpan di database karena
    // file di server Vercel tidak permanen.
    public function up(): void
    {
        Schema::create('foto_unggahan', function (Blueprint $table) {
            $table->id();
            $table->string('path')->unique();
            $table->string('tipe', 50);
            $table->longText('isi');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('foto_unggahan');
    }
};
