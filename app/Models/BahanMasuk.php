<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class BahanMasuk extends Model
{
    protected $table = 'bahan_masuk';

    protected $fillable = [
        'id_bahan',
        'id_pengguna',
        'tanggal_masuk',
        'jumlah',
        'foto_nota',
    ];

     /** Folder foto nota di disk "public" (storage/app/public/nota). */
    public const FOLDER_NOTA = 'nota';

    /** URL publik foto nota, atau null jika tidak ada. */
    public function urlNota(): ?string
    {
        return $this->foto_nota ? asset('storage/'.$this->foto_nota) : null;
    }

    protected function casts(): array
    {
        return [
            'tanggal_masuk' => 'datetime',
            'jumlah' => 'decimal:2',
        ];
    }

    public function bahan(): BelongsTo
    {
        return $this->belongsTo(Bahan::class, 'id_bahan');
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_pengguna');
    }

    /** Pengeluaran kas jika bahan ini dibeli (opsional) */
    public function transaksiKas(): HasOne
    {
        return $this->hasOne(TransaksiKas::class, 'id_bahan_masuk');
    }
}