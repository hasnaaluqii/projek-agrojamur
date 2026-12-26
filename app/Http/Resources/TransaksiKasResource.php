<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
/**
 * Bentuk JSON satu transaksi kas – Anggota 5.
 * Data pengguna hanya id dan nama (tanpa password, remember_token, nomor WA).
 * "otomatis" = true untuk kas masuk dari pesanan (read-only) dan kas keluar dari bahan masuk.
 *
 * @mixin \App\Models\TransaksiKas
 */
class TransaksiKasResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $sumber = match (true) {
            $this->id_pesanan !== null => 'pesanan',
            $this->id_bahan_masuk !== null => 'bahan_masuk',
            default => 'manual',
        };

        return [
            'id' => $this->id,
            'waktu_transaksi' => $this->waktu_transaksi?->toIso8601String(),
            'jenis_arus' => $this->jenis_arus,
            'kategori' => $this->kategori,
            'nominal' => (float) $this->nominal,
            'keterangan' => $this->keterangan,
            'sumber' => $sumber,
            'otomatis' => $sumber !== 'manual',
            'dapat_diubah' => $sumber === 'manual',
            'pesanan' => $this->when($this->id_pesanan !== null, fn () => [
                'id' => $this->id_pesanan,
                'nama_pembeli' => $this->pesanan?->nama_pembeli,
            ]),
            'bahan_masuk' => $this->when($this->id_bahan_masuk !== null, fn () => [
                'id' => $this->id_bahan_masuk,
                'nama_bahan' => $this->bahanMasuk?->bahan?->nama_bahan,
                'jumlah' => (float) $this->bahanMasuk?->jumlah,
                // Foto nota pembelian (opsional, null jika tidak diunggah)
                'foto_nota' => $this->bahanMasuk?->foto_nota,
                'foto_nota_url' => $this->bahanMasuk?->urlNota(),
            ]),
            'dicatat_oleh' => [
                'id' => $this->id_pengguna,
                'nama_lengkap' => $this->pengguna?->nama_lengkap,
            ],
            'dibuat_pada' => $this->created_at?->toIso8601String(),
            'diperbarui_pada' => $this->updated_at?->toIso8601String(),
        ];
    }
}