<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransaksiKas extends Model
{
    protected $table = 'transaksi_kas';

    protected $fillable = [
        'id_pengguna',
        'id_pesanan',
        'id_bahan_masuk',
        'waktu_transaksi',
        'jenis_arus',
        'kategori',
        'nominal',
        'keterangan',
    ];

    protected function casts(): array
    {
        return [
            'waktu_transaksi' => 'datetime',
            'nominal' => 'decimal:2',
        ];
    }

    /** Kas masuk otomatis dari pesanan bersifat read-only di modul kas */
    public function isOtomatisDariPesanan(): bool
    {
        return $this->id_pesanan !== null;
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_pengguna');
    }

    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class, 'id_pesanan');
    }

    public function bahanMasuk(): BelongsTo
    {
        return $this->belongsTo(BahanMasuk::class, 'id_bahan_masuk');
    }

    public function scopeMasuk($query)
    {
        return $query->where('jenis_arus', 'Masuk');
    }

    public function scopeKeluar($query)
    {
        return $query->where('jenis_arus', 'Keluar');
    }
}