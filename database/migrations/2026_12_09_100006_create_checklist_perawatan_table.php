<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('checklist_perawatan', function (Blueprint $table) {
            $table->id();

            $table->foreignId('id_sop')
                ->constrained('sop_perawatan')->restrictOnDelete();

            $table->foreignId('id_kumbung')
                ->constrained('kumbung')->restrictOnDelete();

            $table->foreignId('id_pengguna')
                ->constrained('users')->restrictOnDelete();

            $table->date('tanggal')->index();

            $table->unsignedTinyInteger('sesi_ke')->default(1);

            $table->enum('status', [
                'Selesai',
                'Belum'
            ])->default('Belum');

            $table->time('jam_selesai')->nullable();

            $table->timestamps();

            // Satu baris per SOP per kumbung per tanggal per sesi
            $table->unique(
                ['id_sop', 'id_kumbung', 'tanggal', 'sesi_ke'],
                'checklist_unik'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('checklist_perawatan');
    }
};