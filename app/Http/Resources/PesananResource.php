<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PesananResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'tanggal_pesan' => $this->tanggal_pesan?->toIso8601String(),
            'nama_pembeli' => $this->nama_pembeli,
            'jumlah_kg' => (float) $this->jumlah_kg,
            'harga_per_kg' => (float) $this->harga_per_kg,
            'total_harga' => (float) $this->total_harga,
            'metode_kirim' => $this->metode_kirim,
            'status_bayar' => $this->status_bayar,
            'dicatat_oleh' => [
                'id' => $this->id_pengguna,
                'nama_lengkap' => $this->pengguna?->nama_lengkap,
            ],

            'kas_masuk' => $this->whenLoaded('transaksiKas', fn () => $this->transaksiKas ? [
                'id' => $this->transaksiKas->id,
                'waktu_transaksi' => $this->transaksiKas->waktu_transaksi?->toIso8601String(),
                'kategori' => $this->transaksiKas->kategori,
                'nominal' => (float) $this->transaksiKas->nominal,
            ] : null),

            'retur' => $this->whenLoaded('retur', fn () => $this->retur->map(fn ($r) => [
                'id' => $r->id,
                'tanggal_retur' => $r->tanggal_retur?->toIso8601String(),
                'jenis_retur' => $r->jenis_retur,
                'jumlah' => (float) $r->jumlah,
                'status' => $r->status,
            ])->values()),

            'dibuat_pada' => $this->created_at?->toIso8601String(),
            'diperbarui_pada' => $this->updated_at?->toIso8601String(),
        ];
    }
}