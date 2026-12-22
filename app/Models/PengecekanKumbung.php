<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengecekanKumbung extends Model
{
    protected $table = 'pengecekan_kumbung';

    protected $fillable = [
        'id_kumbung',
        'id_pengguna',
        'waktu_cek',
        'suhu_celsius',
        'kelembapan_persen',
        'sudah_disiram',
        'waktu_siram',
    ];

    protected function casts(): array
    {
        return [
            'waktu_cek' => 'datetime',
            'waktu_siram' => 'datetime',
            'suhu_celsius' => 'decimal:1',
            'kelembapan_persen' => 'decimal:1',
            'sudah_disiram' => 'boolean',
        ];
    }

    public function kumbung(): BelongsTo
    {
        return $this->belongsTo(Kumbung::class, 'id_kumbung');
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_pengguna');
    }
}