<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Bahan extends Model
{
    protected $table = 'bahan';

    protected $fillable = [
        'nama_bahan',
        'satuan',
        'stok_saat_ini',
        'batas_minimum',
        'takaran_per_baglog',
    ];

    protected function casts(): array
    {
        return [
            'stok_saat_ini' => 'decimal:2',
            'batas_minimum' => 'decimal:2',
            'takaran_per_baglog' => 'decimal:2',
        ];
    }

    /** Menipis jika stok di bawah batas minimum */
    public function isMenipis(): bool
    {
        return (float) $this->stok_saat_ini
            < (float) $this->batas_minimum;
    }

    /** "Aman" atau "Menipis" (dihitung, tidak disimpan) */
    public function statusStok(): string
    {
        return $this->isMenipis() ? 'Menipis' : 'Aman';
    }

    public function bahanMasuk(): HasMany
    {
        return $this->hasMany(BahanMasuk::class, 'id_bahan');
    }

    public function pemakaian(): HasMany
    {
        return $this->hasMany(PemakaianBahan::class, 'id_bahan');
    }
}