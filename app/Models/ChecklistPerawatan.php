<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChecklistPerawatan extends Model
{
    protected $table = 'checklist_perawatan';

    protected $fillable = [
        'id_sop',
        'id_kumbung',
        'id_pengguna',
        'tanggal',
        'sesi_ke',
        'status',
        'jam_selesai',
    ];

    protected function casts(): array
    {
        return [
            'tanggal' => 'date',
            'sesi_ke' => 'integer',
        ];
    }

    public function sop(): BelongsTo
    {
        return $this->belongsTo(SopPerawatan::class, 'id_sop');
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