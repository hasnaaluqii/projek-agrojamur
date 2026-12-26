<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * Bentuk JSON satu data produksi harian (Anggota 2).
 * Kolom sensitif pengguna (password, remember_token, no_whatsapp) tidak dikirim.
 * Rincian pemakaian bahan hanya dikirim jika relasinya dimuat (endpoint show).
 *
 * @mixin \App\Models\ProduksiHarian
 */
class ProduksiResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tanggal' => $this->tanggal?->toDateString(),
            'petugas' => [
                'id' => $this->id_pengguna,
                'nama_lengkap' => $this->pengguna?->nama_lengkap,
            ],
            'jumlah_baglog_baru' => (int) $this->jumlah_baglog_baru,
            'jumlah_baglog_rusak' => (int) $this->jumlah_baglog_rusak,
            'berat_panen_kg' => (float) $this->berat_panen_kg,

            // Dihitung ulang (tidak disimpan di database)
            'baglog_bagus' => $this->baglogBagus(),
            'efisiensi_persen' => $this->efisiensi(),

            'pemakaian_bahan' => $this->whenLoaded('pemakaianBahan', fn () => $this->pemakaianBahan->map(fn ($p) => [
                'id' => $p->id,
                'bahan' => [
                    'id' => $p->id_bahan,
                    'nama_bahan' => $p->bahan?->nama_bahan,
                    'satuan' => $p->bahan?->satuan,
                ],
                'jumlah_dipakai' => (float) $p->jumlah_dipakai,
                'tanggal' => $p->tanggal?->toDateString(),
            ])->values()),
            'dibuat_pada' => $this->created_at?->toIso8601String(),
            'diperbarui_pada' => $this->updated_at?->toIso8601String(),
        ];
    }
}