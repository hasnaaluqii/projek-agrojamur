<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Pesanan extends Model
{
    protected $table = 'pesanan';

    protected $fillable = [
        'id_pengguna',
        'tanggal_pesan',
        'nama_pembeli',
        'jumlah_kg',
        'harga_per_kg',
        'total_harga',
        'metode_kirim',
        'status_bayar',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_pesan' => 'datetime',
            'jumlah_kg' => 'decimal:2',
            'harga_per_kg' => 'decimal:2',
            'total_harga' => 'decimal:2',
        ];
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_pengguna');
    }

    /** Kas masuk otomatis (maksimal satu per pesanan) */
    public function transaksiKas(): HasOne
    {
        return $this->hasOne(TransaksiKas::class, 'id_pesanan');
    }

    public function retur(): HasMany
    {
        return $this->hasMany(Retur::class, 'id_pesanan');
    }
}