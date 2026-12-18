<?php

namespace Database\Seeders;

use App\Models\Bahan;
use App\Models\BahanMasuk;
use App\Models\ChecklistPerawatan;
use App\Models\Kumbung;
use App\Models\PemakaianBahan;
use App\Models\PengecekanKumbung;
use App\Models\Pesanan;
use App\Models\ProduksiHarian;
use App\Models\Retur;
use App\Models\SesiKukusan;
use App\Models\SopPerawatan;
use App\Models\TransaksiKas;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        // Data dummy tidak boleh masuk database production.
        if (app()->isProduction()) {
            throw new RuntimeException(
                'DemoDataSeeder tidak boleh dijalankan di production.'
            );
        }

        $owner = User::where('divisi', 'owner')->firstOrFail();
        $farm = User::where('divisi', 'farm')->firstOrFail();
        $office = User::where('divisi', 'office')->firstOrFail();

        mt_srand(2026);

        DB::transaction(function () use ($owner, $farm, $office) {
            $this->seedProduksiDanStok($farm, $office);
            $this->seedPesananDanRetur($office);
            $this->seedPengeluaranRutin($office);
            $this->seedFarmHariIni($farm, $owner);
        });
    }

    private function seedProduksiDanStok(User $farm, User $office): void
    {
        $bahanList = Bahan::all();

        $stok = $bahanList->mapWithKeys(
            fn ($b) => [$b->id => (float) $b->stok_saat_ini]
        )->all();

        $hargaBahan = [
            'Serbuk Kayu' => 500,
            'Bekatul' => 3000,
            'Kapur Pertanian' => 1500,
            'Bibit Jamur F2' => 12000,
            'Plastik Baglog PP' => 25000,
        ];

        $mulai = today()->subMonthsNoOverflow(5)->startOfMonth();

        for ($tgl = $mulai->copy(); $tgl->lte(today()); $tgl->addDay()) {

            $hariTerakhir = $tgl->diffInDays(today()) < 5;

            foreach ($bahanList as $b) {
                if (
                    ! $hariTerakhir &&
                    $stok[$b->id] < 2 * (float) $b->batas_minimum
                ) {
                    $jumlah = round((float) $b->batas_minimum * 4, 2);

                    $masuk = BahanMasuk::create([
                        'id_bahan' => $b->id,
                        'id_pengguna' => $office->id,
                        'tanggal_masuk' => $tgl->copy()->setTime(8, 30),
                        'jumlah' => $jumlah,
                    ]);

                    TransaksiKas::create([
                        'id_pengguna' => $office->id,
                        'id_bahan_masuk' => $masuk->id,
                        'waktu_transaksi' => $tgl->copy()->setTime(8, 35),
                        'jenis_arus' => 'Keluar',
                        'kategori' => 'Beli Bahan',
                        'nominal' => $jumlah * ($hargaBahan[$b->nama_bahan] ?? 1000),
                        'keterangan' => 'Beli '.$b->nama_bahan.' (dummy)',
                    ]);

                    $stok[$b->id] += $jumlah;
                }
            }

            $baru = ($tgl->day % 3 === 0) ? mt_rand(100, 220) : 0;

            foreach ($bahanList as $b) {
                if ($stok[$b->id] < $baru * (float) $b->takaran_per_baglog) {
                    $baru = 0;
                }
            }

            $rusak = $baru > 0
                ? (int) round($baru * mt_rand(3, 10) / 100)
                : 0;

            $panen = mt_rand(250, 650) / 10;

            $produksi = ProduksiHarian::create([
                'id_pengguna' => $farm->id,
                'tanggal' => $tgl->toDateString(),
                'jumlah_baglog_baru' => $baru,
                'jumlah_baglog_rusak' => $rusak,
                'berat_panen_kg' => $panen,
            ]);

            if ($baru > 0) {
                foreach ($bahanList as $b) {
                    $pakai = round(
                        $baru * (float) $b->takaran_per_baglog,
                        2
                    );

                    if ($pakai <= 0) {
                        continue;
                    }

                    PemakaianBahan::create([
                        'id_produksi' => $produksi->id,
                        'id_bahan' => $b->id,
                        'id_pengguna' => $farm->id,
                        'tanggal' => $tgl->toDateString(),
                        'jumlah_dipakai' => $pakai,
                    ]);

                    $stok[$b->id] -= $pakai;
                }
            }
        }

        foreach ($bahanList as $b) {
            $b->update([
                'stok_saat_ini' => round(max(0, $stok[$b->id]), 2),
            ]);
        }
    }

    private function seedPesananDanRetur(User $office): void
    {
        $pembeli = [
            'Warung Bu Dewi',
            'Pasar Wage - Pak Darto',
            'RM Sederhana',
            'Bu Sri Katering',
            'Toko Sayur Makmur',
            'Pak Joko Tengkulak',
            'Warung Mak Ijah',
            'Pedagang Pasar Manis',
        ];

        $metode = config('agro.metode_kirim');
        $harga = (float) config('agro.harga_jamur_per_kg');

        $mulai = today()->subMonthsNoOverflow(5)->startOfMonth();

        for ($tgl = $mulai->copy(); $tgl->lte(today()); $tgl->addDay()) {

            $jumlahOrder = mt_rand(1, 3);

            for ($i = 0; $i < $jumlahOrder; $i++) {

                $kg = mt_rand(5, 25);

                $waktu = $tgl->copy()->setTime(
                    mt_rand(7, 16),
                    mt_rand(0, 59)
                );

                $lunas = mt_rand(1, 100) <= 85;

                $pesanan = Pesanan::create([
                    'id_pengguna' => $office->id,
                    'tanggal_pesan' => $waktu,
                    'nama_pembeli' => $pembeli[array_rand($pembeli)],
                    'jumlah_kg' => $kg,
                    'harga_per_kg' => $harga,
                    'total_harga' => $kg * $harga,
                    'metode_kirim' => $metode[array_rand($metode)],
                    'status_bayar' => $lunas ? 'Lunas' : 'Belum',
                ]);

                if ($lunas) {
                    TransaksiKas::create([
                        'id_pengguna' => $office->id,
                        'id_pesanan' => $pesanan->id,
                        'waktu_transaksi' => $waktu,
                        'jenis_arus' => 'Masuk',
                        'kategori' => 'Penjualan',
                        'nominal' => $pesanan->total_harga,
                        'keterangan' => 'Pesanan '.$pesanan->nama_pembeli,
                    ]);
                }

                if (mt_rand(1, 100) <= 3) {
                    Retur::create([
                        'id_pengguna' => $office->id,
                        'id_pesanan' => $pesanan->id,
                        'tanggal_retur' => $waktu->copy()->addHours(3),
                        'nama_pelanggan' => $pesanan->nama_pembeli,
                        'jenis_retur' => 'Jamur',
                        'jumlah' => mt_rand(1, 3),
                        'status' => 'Selesai',
                    ]);
                }
            }

            if ($tgl->dayOfWeek === Carbon::SATURDAY) {
                Retur::create([
                    'id_pengguna' => $office->id,
                    'id_pesanan' => null,
                    'tanggal_retur' => $tgl->copy()->setTime(10, 0),
                    'nama_pelanggan' => 'Petani Mitra',
                    'jenis_retur' => 'Baglog',
                    'jumlah' => mt_rand(2, 10),
                    'status' => 'Selesai',
                ]);
            }
        }
    }

    private function seedPengeluaranRutin(User $office): void
    {
        $mulai = today()->subMonthsNoOverflow(5)->startOfMonth();

        for ($tgl = $mulai->copy(); $tgl->lte(today()); $tgl->addDay()) {

            if ($tgl->day === 5) {
                $this->kasKeluar(
                    $office,
                    $tgl->copy()->setTime(9, 0),
                    'Listrik Kumbung',
                    mt_rand(35, 55) * 10000,
                    'Token listrik kumbung (dummy)'
                );
            }

            if ($tgl->dayOfWeek === Carbon::MONDAY) {
                $this->kasKeluar(
                    $office,
                    $tgl->copy()->setTime(7, 30),
                    'Gas & Kayu',
                    mt_rand(15, 30) * 10000,
                    'Gas dan kayu bakar (dummy)'
                );
            }

            if (mt_rand(1, 100) <= 30) {
                $this->kasKeluar(
                    $office,
                    $tgl->copy()->setTime(13, 15),
                    'Ongkir & Bensin',
                    mt_rand(2, 8) * 10000,
                    'Bensin antar pesanan (dummy)'
                );
            }
        }
    }

    private function kasKeluar(
        User $user,
        Carbon $waktu,
        string $kategori,
        float $nominal,
        string $keterangan
    ): void {
        TransaksiKas::create([
            'id_pengguna' => $user->id,
            'waktu_transaksi' => $waktu,
            'jenis_arus' => 'Keluar',
            'kategori' => $kategori,
            'nominal' => $nominal,
            'keterangan' => $keterangan,
        ]);
    }

    private function seedFarmHariIni(User $farm, User $owner): void
    {
        foreach (Kumbung::all() as $kumbung) {

            for ($hari = 2; $hari >= 0; $hari--) {

                foreach ([8, 14] as $jam) {
                }
            }
        }
    }
}