<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Kumbung extends Model
{
    protected $table = 'kumbung';

    protected $fillable = [
        'nama_kumbung',
        'tanggal_mulai_siklus',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_mulai_siklus' => 'date',
        ];
    }

    /** Hari ke-berapa siklus tumbuh (hari pertama = 1). Null jika belum diisi. */
    public function hariSiklus(): ?int
    {
        if (! $this->tanggal_mulai_siklus) {
            return null;
        }

        return (int) $this->tanggal_mulai_siklus
            ->startOfDay()->diffInDays(today()) + 1;
    }

    public function pengecekan(): HasMany
    {
        return $this->hasMany(PengecekanKumbung::class, 'id_kumbung');
    }

    public function checklistPerawatan(): HasMany
    {
        return $this->hasMany(ChecklistPerawatan::class, 'id_kumbung');
    }

    public function scopeAktif($query)
    {
        return $query->where('status', 'Aktif');
    }
}