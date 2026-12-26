<?php

namespace App\Services;

use App\Models\Bahan;
use App\Models\BahanMasuk;
use App\Models\PemakaianBahan;
use App\Models\ProduksiHarian;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Satu-satunya pintu perubahan stok bahan baku.
 *
 * Dipakai oleh:
 * - Anggota 2 (Produksi): kurangiUntukProduksi() saat simpan/edit,
 * kembalikanDariProduksi() saat edit/hapus.
 * - Anggota 5 (Stok Gudang): tambahStok() saat bahan masuk.
 *
 * Semua method memakai DB::transaction() + lockForUpdate(). Jika dipanggil
 * di dalam transaksi lain, Laravel memakai savepoint sehingga seluruh
 * perubahan tetap dibatalkan bersama bila terjadi kegagalan.
 */
class StokService
{
    /**
     * Potong stok semua bahan sesuai takaran_per_baglog × jumlah baglog baru,
     * lalu catat satu baris pemakaian_bahan per bahan.
     *
     * @throws ValidationException jika ada bahan yang stoknya tidak cukup
     * (key error: jumlah_baglog_baru)
     */
    public function kurangiUntukProduksi(ProduksiHarian $produksi): void
    {
        $jumlahBaglog = (int) $produksi->jumlah_baglog_baru;

        if ($jumlahBaglog <= 0) {
            return;
        }

        DB::transaction(function () use ($produksi, $jumlahBaglog) {
            $bahanList = Bahan::where('takaran_per_baglog', '>', 0)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            // 1) Periksa semua bahan dulu agar pesan error memuat semua yang kurang
            $kurang = [];
            foreach ($bahanList as $bahan) {
                $butuh = $this->kebutuhan($bahan, $jumlahBaglog);
                if ((float) $bahan->stok_saat_ini < $butuh) {
                    $kurang[] = sprintf(
                        '%s (butuh %s %s, tersedia %s %s)',
                        $bahan->nama_bahan,
                        $this->angka($butuh), $bahan->satuan,
                        $this->angka((float) $bahan->stok_saat_ini), $bahan->satuan
                    );
                }
            }

            if ($kurang) {
                throw ValidationException::withMessages([
                    'jumlah_baglog_baru' => 'Stok bahan tidak mencukupi: '.implode('; ', $kurang).'.',
                ]);
            }

            // 2) Potong stok dan catat pemakaian
            foreach ($bahanList as $bahan) {
                $butuh = $this->kebutuhan($bahan, $jumlahBaglog);

                $bahan->decrement('stok_saat_ini', $butuh);
                PemakaianBahan::create([
                    'id_produksi' => $produksi->id,
                    'id_bahan' => $bahan->id,
                    'id_pengguna' => $produksi->id_pengguna,
                    'tanggal' => $produksi->tanggal,
                    'jumlah_dipakai' => $butuh,
                ]);
            }
        });
    }

    /**
     * Kembalikan stok dari semua baris pemakaian_bahan milik produksi ini,
     * lalu hapus baris pemakaian tersebut. Dipakai saat edit dan hapus produksi.
     */
    public function kembalikanDariProduksi(ProduksiHarian $produksi): void
    {
        DB::transaction(function () use ($produksi) {
            $pemakaian = PemakaianBahan::where('id_produksi', $produksi->id)
                ->lockForUpdate()
                ->get();

            if ($pemakaian->isEmpty()) {
                return;
            }

            $bahanList = Bahan::whereIn('id', $pemakaian->pluck('id_bahan'))
                ->orderBy('id')
                ->lockForUpdate()
                ->get()
                ->keyBy('id');

            foreach ($pemakaian as $p) {
                $bahanList[$p->id_bahan]?->increment('stok_saat_ini', (float) $p->jumlah_dipakai);
            }

            PemakaianBahan::where('id_produksi', $produksi->id)->delete();
        });
    }

    /**
     * Perkiraan kebutuhan bahan untuk sejumlah baglog tanpa mengubah stok.
     * Berguna untuk pratinjau di form produksi.
     *
     * @return array<int, array{nama: string, satuan: string, butuh: float, stok: float, cukup: bool}>
     */
    public function pratinjauKebutuhan(int $jumlahBaglog): array
    {
        return Bahan::where('takaran_per_baglog', '>', 0)->orderBy('id')->get()
            ->map(function (Bahan $b) use ($jumlahBaglog) {
                $butuh = $this->kebutuhan($b, $jumlahBaglog);

                return [
                    'nama' => $b->nama_bahan,
                    'satuan' => $b->satuan,
                    'butuh' => $butuh,
                    'stok' => (float) $b->stok_saat_ini,
                    'cukup' => (float) $b->stok_saat_ini >= $butuh,
                ];
            })->all();
    }

    private function kebutuhan(Bahan $bahan, int $jumlahBaglog): float
    {
        return round((float) $bahan->takaran_per_baglog * $jumlahBaglog, 2);
    }

    private function angka(float $n): string
    {
        return number_format($n, $n == floor($n) ? 0 : 2, ',', '.');
    }
}