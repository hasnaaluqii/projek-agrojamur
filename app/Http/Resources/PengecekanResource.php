<?php

namespace App\Http\Resources;

use App\Services\SopEvaluator;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PengecekanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $sop = app(SopEvaluator::class);

        return [
            'id'                => $this->id,
            'kumbung'           => [
                'id'           => $this->id_kumbung,
                'nama_kumbung' => $this->kumbung?->nama_kumbung,
            ],
            'petugas'           => [
                'id'           => $this->id_pengguna,
                'nama_lengkap' => $this->pengguna?->nama_lengkap,
            ],
            'waktu_cek'         => $this->waktu_cek?->toIso8601String(),
            'suhu_celsius'      => (float) $this->suhu_celsius,
            'kelembapan_persen' => (float) $this->kelembapan_persen,
            'sudah_disiram'     => (bool) $this->sudah_disiram,
            'waktu_siram'       => $this->waktu_siram?->toIso8601String(),

            'evaluasi'          => [
                'suhu'         => $sop->evaluasiSuhu($this->suhu_celsius)['label'],
                'kelembapan'   => $sop->evaluasiKelembapan($this->kelembapan_persen)['label'],
                'perlu_disiram'=> $sop->perluDisiram($this->suhu_celsius, $this->kelembapan_persen),
            ],

            'dibuat_pada'       => $this->created_at?->toIso8601String(),
            'diperbarui_pada'   => $this->updated_at?->toIso8601String(),
        ];
    }
}