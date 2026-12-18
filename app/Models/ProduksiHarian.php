<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ProduksiHarian extends Model
{
    protected $table = 'produksi_harian';

    protected $fillable = [
        'id_pengguna',
        'tanggal',
        'jumlah_baglog_baru',
        'jumlah_baglog_rusak',
        'berat_panen_kg',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'jumlah_baglog_baru' => 'integer',
            'jumlah_baglog_rusak' => 'integer',
            'berat_panen_kg' => 'decimal:2',
        ];
    }

    /** Baglog bagus = baru - rusak (dihitung, tidak disimpan) */
    public function baglogBagus(): int
    {
        return max(
            0,
            $this->jumlah_baglog_baru - $this->jumlah_baglog_rusak
        );
    }

    /** Efisiensi baglog (%) atau null jika tidak ada baglog baru */
    public function efisiensi(): ?float
    {
        return $this->jumlah_baglog_baru > 0
            ? round(
                $this->baglogBagus() / $this->jumlah_baglog_baru * 100,
                1
            )
            : null;
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_pengguna');
    }

    public function pemakaianBahan(): HasMany
    {
        return $this->hasMany(PemakaianBahan::class, 'id_produksi');
    }
}