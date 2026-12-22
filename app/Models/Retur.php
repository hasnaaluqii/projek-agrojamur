<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Retur extends Model
{
    protected $table = 'retur';

    protected $fillable = [
        'id_pengguna',
        'id_pesanan',
        'tanggal_retur',
        'nama_pelanggan',
        'jenis_retur',
        'jumlah',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_retur' => 'datetime',
            'jumlah' => 'decimal:2',
        ];
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_pengguna');
    }

    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class, 'id_pesanan');
    }
}