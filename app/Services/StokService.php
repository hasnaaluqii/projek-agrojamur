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
     * Catat bahan masuk dan tambahkan stok.
     *
     * @return BahanMasuk baris bahan_masuk yang baru dibuat
     */
    public function tambahStok(int $idBahan, float $jumlah, int $idPengguna, ?Carbon $waktu = null): BahanMasuk
    {
        if ($jumlah <= 0) {
            throw ValidationException::withMessages([
                'jumlah' => 'Jumlah bahan masuk harus lebih dari 0.',
            ]);
        }
 
        return DB::transaction(function () use ($idBahan, $jumlah, $idPengguna, $waktu) {
            $bahan = Bahan::whereKey($idBahan)->lockForUpdate()->firstOrFail();
 
            $masuk = BahanMasuk::create([
                'id_bahan'      => $bahan->id,
                'id_pengguna'   => $idPengguna,
                'tanggal_masuk' => $waktu ?? now(),
                'jumlah'        => $jumlah,
            ]);
 
            $bahan->increment('stok_saat_ini', $jumlah);
 
            return $masuk;
        });
    }
 
    /**
     * Ubah catatan bahan masuk (Anggota 5): stok bahan lama dikurangi jumlah lama,
     * stok bahan baru ditambah jumlah baru. Ditolak jika stok bahan lama menjadi minus
     * (bahan sudah terpakai produksi) atau melewati kapasitas kolom stok.
     *
     * @throws ValidationException (key error: jumlah)
     */
    public function ubahBahanMasuk(BahanMasuk $masuk, int $idBahanBaru, float $jumlahBaru, Carbon $waktu): BahanMasuk
    {
        if ($jumlahBaru <= 0) {
            throw ValidationException::withMessages(['jumlah' => 'Jumlah bahan masuk harus lebih dari 0.']);
        }
 
        return DB::transaction(function () use ($masuk, $idBahanBaru, $jumlahBaru, $waktu) {
            $terkunci = BahanMasuk::whereKey($masuk->id)->lockForUpdate()->firstOrFail();
 
            // Kunci kedua baris bahan dengan urutan id yang sama agar tidak saling menunggu
            $bahanList = Bahan::whereIn('id', [$terkunci->id_bahan, $idBahanBaru])
                ->orderBy('id')->lockForUpdate()->get()->keyBy('id');
            $lama = $bahanList[$terkunci->id_bahan];
            $baru = $bahanList[$idBahanBaru] ?? throw ValidationException::withMessages(['id_bahan' => 'Jenis bahan tidak ditemukan.']);
 
            $stokLama = round((float) $lama->stok_saat_ini - (float) $terkunci->jumlah, 2);
            $stokBaru = round(($lama->id === $baru->id ? $stokLama : (float) $baru->stok_saat_ini) + $jumlahBaru, 2);
 
            if ($lama->id !== $baru->id && $stokLama < 0) {
                $this->tolakMinus($lama, $stokLama);
            }
            if ($lama->id === $baru->id && $stokBaru < 0) {
                $this->tolakMinus($lama, $stokBaru);
            }
            if ($stokBaru > self::STOK_MAKS) {
                throw ValidationException::withMessages([
                    'jumlah' => 'Stok '.$baru->nama_bahan.' akan melebihi batas penyimpanan '.$this->angka(self::STOK_MAKS).' '.$baru->satuan.'.',
                ]);
            }
 
            if ($lama->id === $baru->id) {
                $lama->update(['stok_saat_ini' => $stokBaru]);
            } else {
                $lama->update(['stok_saat_ini' => $stokLama]);
                $baru->update(['stok_saat_ini' => $stokBaru]);
            }
 
            $terkunci->update([
                'id_bahan'      => $baru->id,
                'jumlah'        => $jumlahBaru,
                'tanggal_masuk' => $waktu,
            ]);
 
            return $terkunci;
        });
    }
 
    /**
     * Hapus catatan bahan masuk (Anggota 5): stok dikurangi jumlahnya.
     * Ditolak jika stok menjadi minus. Kas pengeluaran terkait dihapus pemanggil
     * di transaksi yang sama (FK transaksi_kas.id_bahan_masuk).
     *
     * @throws ValidationException (key error: jumlah)
     */
    public function hapusBahanMasuk(BahanMasuk $masuk): void
    {
        DB::transaction(function () use ($masuk) {
            $terkunci = BahanMasuk::whereKey($masuk->id)->lockForUpdate()->firstOrFail();
            $bahan = Bahan::whereKey($terkunci->id_bahan)->lockForUpdate()->firstOrFail();
 
            $sisa = round((float) $bahan->stok_saat_ini - (float) $terkunci->jumlah, 2);
            if ($sisa < 0) {
                $this->tolakMinus($bahan, $sisa);
            }
 
            $bahan->update(['stok_saat_ini' => $sisa]);
            $terkunci->delete();
        });
    }
 
    /** Kapasitas kolom stok_saat_ini decimal(8,2). */
    public const STOK_MAKS = 999999.99;
 
    private function tolakMinus(Bahan $bahan, float $hasil): never
    {
        throw ValidationException::withMessages([
            'jumlah' => sprintf(
                'Stok %s akan menjadi minus (%s %s) karena sebagian sudah terpakai produksi. Perubahan dibatalkan.',
                $bahan->nama_bahan, $this->angka($hasil), $bahan->satuan
            ),
        ]);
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