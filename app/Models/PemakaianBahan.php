<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PemakaianBahan extends Model
{
    protected $table = 'pemakaian_bahan';

    protected $fillable = [
        'id_produksi',
        'id_bahan',
        'id_pengguna',
        'tanggal',
        'jumlah_dipakai',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'jumlah_dipakai' => 'decimal:2',
        ];
    }

    public function produksi(): BelongsTo
    {
        return $this->belongsTo(ProduksiHarian::class, 'id_produksi');
    }

    public function bahan(): BelongsTo
    {
        return $this->belongsTo(Bahan::class, 'id_bahan');
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_pengguna');
    }
}