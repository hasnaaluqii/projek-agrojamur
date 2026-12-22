<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class SopPerawatan extends Model
{
    protected $table = 'sop_perawatan';

    protected $fillable = [
        'nama_sop',
        'deskripsi',
        'jadwal',
    ];

    public function checklist(): HasMany
    {
        return $this->hasMany(ChecklistPerawatan::class, 'id_sop');
    }
}