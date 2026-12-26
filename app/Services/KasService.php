<?php

namespace App\Services;

use App\Models\Pesanan;
use App\Models\TransaksiKas;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class KasService
{
    public const KATEGORI = 'Penjualan';

    /**
     * @param Carbon|null     
     * @return string|null   
     */
    
    public function sinkronkanPesanan(Pesanan $pesanan, int $idPengguna, ?Carbon $tanggalPesanLama = null): ?string
    {
        return DB::transaction(function () use ($pesanan, $idPengguna, $tanggalPesanLama) {
            $kas = TransaksiKas::where('id_pesanan', $pesanan->id)->lockForUpdate()->first();

            if ($pesanan->status_bayar !== 'Lunas') {
                if (! $kas) {
                    return null;
                }
                $kas->delete();

                return 'dihapus';
            }

            if (! $kas) {
                $waktu = $pesanan->wasRecentlyCreated ? $pesanan->tanggal_pesan : now();
                if ($waktu->lt($pesanan->tanggal_pesan)) {
                    $waktu = $pesanan->tanggal_pesan;
                }

                TransaksiKas::create([
                    'id_pengguna'     => $idPengguna,
                    'id_pesanan'      => $pesanan->id,
                    'id_bahan_masuk' => null,
                    'waktu_transaksi' => $waktu,
                    'jenis_arus'    => 'Masuk',
                    'kategori'      => self::KATEGORI,
                    'nominal'       => $pesanan->total_harga,
                    'keterangan'    => $this->keterangan($pesanan),
                ]);

                return 'dibuat';
            }

            $perubahan = [
                'jenis_arus' => 'Masuk',
                'kategori'   => self::KATEGORI,
                'nominal'    => $pesanan->total_harga,
                'keterangan' => $this->keterangan($pesanan),
            ];

            if ($tanggalPesanLama && $kas->waktu_transaksi->equalTo($tanggalPesanLama)) {
                $perubahan['waktu_transaksi'] = $pesanan->tanggal_pesan;
            } elseif ($kas->waktu_transaksi->lt($pesanan->tanggal_pesan)) {
                $perubahan['waktu_transaksi'] = $pesanan->tanggal_pesan;
            }

            $kas->fill($perubahan);
            if (! $kas->isDirty()) {
                return null;
            }
            $kas->save();

            return 'diperbarui';
        });
    }

    public function hapusUntukPesanan(Pesanan $pesanan): bool
    {
        return DB::transaction(function () use ($pesanan) {
            $kas = TransaksiKas::where('id_pesanan', $pesanan->id)->lockForUpdate()->first();

            return $kas ? (bool) $kas->delete() : false;
        });
    }

    private function keterangan(Pesanan $pesanan): string
    {
        return mb_strimwidth('Pesanan '.$pesanan->nama_pembeli.', '.angka($pesanan->jumlah_kg).' Kg', 0, 255);
    }
}