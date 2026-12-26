<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SesiKukusan extends Model
{
    protected $table = 'sesi_kukusan';

    protected $fillable = [
        'id_pengguna',
        'waktu_mulai',
        'waktu_jeda',
        'total_detik_jeda',
        'waktu_selesai',
        'durasi_target_menit',
        'status',
        'catatan',
    ];

    protected function casts(): array
    {
        return [
            'waktu_mulai' => 'datetime',
            'waktu_jeda' => 'datetime',
            'waktu_selesai' => 'datetime',
            'total_detik_jeda' => 'integer',
            'durasi_target_menit' => 'integer',
        ];
    }

    /**
     * Sisa waktu (detik) dihitung dari server:
     * durasi target - (acuan - waktu_mulai - total_detik_jeda).
     * Saat dijeda, acuan waktu adalah waktu_jeda sehingga sisa tidak berkurang.
     */
    public function sisaDetik(): int
    {
        if (in_array($this->status, ['Selesai', 'Dibatalkan'], true)) {
            return 0;
        }

        $acuan = $this->status === 'Dijeda' && $this->waktu_jeda
            ? $this->waktu_jeda
            : now();

        $berjalan = $this->waktu_mulai->diffInSeconds($acuan)
            - $this->total_detik_jeda;

        return max(
            0,
            (int) ($this->durasi_target_menit * 60 - $berjalan)
        );
    }

    public function pengguna(): BelongsTo
    {
        return $this->belongsTo(User::class, 'id_pengguna');
    }

    public function scopeAktif($query)
    {
        return $query->whereIn('status', ['Berjalan', 'Dijeda']);
    }
}