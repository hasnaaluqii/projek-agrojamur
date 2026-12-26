<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class KaryawanResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'nama_lengkap' => $this->nama_lengkap,
            'username' => $this->username,
            'no_whatsapp' => $this->no_whatsapp,
            'divisi' => $this->divisi,
            'jabatan' => $this->jabatan,
            'status_aktif' => (bool) $this->status_aktif,
            'created_at' => $this->created_at?->toISOString(),
            'updated_at' => $this->updated_at?->toISOString(),
        ];
    }
}