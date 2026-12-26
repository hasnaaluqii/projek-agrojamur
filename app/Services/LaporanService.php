<?php

namespace App\Services;

use App\Models\Bahan;
use App\Models\BahanMasuk;
use App\Models\PemakaianBahan;
use App\Models\Pesanan;
use App\Models\ProduksiHarian;
use App\Models\Retur;
use App\Models\TransaksiKas;
use Illuminate\Support\Carbon;

class LaporanService
{
    public function rekapBulanan(int $tahun, int $bulan): array
    {
        $awal = Carbon::create($tahun, $bulan, 1)->startOfDay();
        $akhir = $awal->copy()->endOfMonth();

        // ===== Kas =====
        $kas = TransaksiKas::whereBetween('waktu_transaksi', [$awal, $akhir])->selectRaw(
            "COALESCE(SUM(CASE WHEN jenis_arus = 'Masuk' THEN nominal ELSE 0 END), 0) AS masuk,
             COALESCE(SUM(CASE WHEN jenis_arus = 'Keluar' THEN nominal ELSE 0 END), 0) AS keluar"
        )->first();
        $uangMasuk = (float) $kas->masuk;
        $uangKeluar = (float) $kas->keluar;

        // ===== Pesanan =====
        $pesanan = Pesanan::whereBetween('tanggal_pesan', [$awal, $akhir])
            ->orderBy('tanggal_pesan')->orderBy('id')
            ->get();

        // ===== Pengeluaran per kategori + rincian =====
        $pengeluaran = TransaksiKas::where('jenis_arus', 'Keluar')
            ->whereBetween('waktu_transaksi', [$awal, $akhir])
            ->orderBy('waktu_transaksi')->orderBy('id')
            ->get();
        $perKategori = $pengeluaran->groupBy('kategori')
            ->map(fn ($g, $kategori) => [
                'kategori' => $kategori,
                'jumlah' => $g->count(),
                'total' => (float) $g->sum('nominal'),
            ])
            ->sortByDesc('total')
            ->values();

        // ===== Produksi & panen per tanggal =====
        $produksi = ProduksiHarian::whereBetween('tanggal', [$awal->toDateString(), $akhir->toDateString()])
            ->selectRaw('tanggal, COUNT(*) AS catatan, SUM(jumlah_baglog_baru) AS baru,
                         SUM(jumlah_baglog_rusak) AS rusak, SUM(berat_panen_kg) AS panen')
            ->groupBy('tanggal')
            ->orderBy('tanggal')
            ->get()
            ->map(fn ($r) => [
                'tanggal' => Carbon::parse($r->tanggal),
                'baru' => (int) $r->baru,
                'rusak' => (int) $r->rusak,
                'bagus' => max(0, (int) $r->baru - (int) $r->rusak),
                'panen' => (float) $r->panen,
            ]);

        $totalPanen = (float) $produksi->sum('panen');
        $totalBaru = (int) $produksi->sum('baru');
        $totalRusak = (int) $produksi->sum('rusak');
        $totalBagus = max(0, $totalBaru - $totalRusak);

        // Rata-rata panen harian = total panen ÷ jumlah hari periode
        // (untuk bulan berjalan dihitung sampai hari ini).
        $hariPeriode = $akhir->isFuture()
            ? (int) $awal->diffInDays(today()) + 1
            : $awal->daysInMonth;

        // ===== Retur =====
        $retur = Retur::with('pesanan')
            ->whereBetween('tanggal_retur', [$awal, $akhir])
            ->orderBy('tanggal_retur')->orderBy('id')
            ->get();

        return [
            'tahun' => $tahun,
            'bulan' => $bulan,
            'awal' => $awal,
            'akhir' => $akhir,
            'periode' => $awal->locale('id')->translatedFormat('F Y'),

            'ringkasan' => [
                'uang_masuk' => $uangMasuk,
                'uang_keluar' => $uangKeluar,
                'untung' => $uangMasuk - $uangKeluar,
                'total_panen' => $totalPanen,
                'hari_periode' => $hariPeriode,
                'rata_panen' => $hariPeriode > 0 ? round($totalPanen / $hariPeriode, 2) : 0.0,
                'baglog_baru' => $totalBaru,
                'baglog_rusak' => $totalRusak,
                'baglog_bagus' => $totalBagus,
                'efisiensi' => $totalBaru > 0 ? round($totalBagus / $totalBaru * 100, 1) : null,
            ],

            'pesanan' => $pesanan,
            'totalPesanan' => [
                'kg' => (float) $pesanan->sum('jumlah_kg'),
                'nilai' => (float) $pesanan->sum('total_harga'),
                'lunas' => (float) $pesanan->where('status_bayar', 'Lunas')->sum('total_harga'),
                'belum' => (float) $pesanan->where('status_bayar', 'Belum')->sum('total_harga'),
            ],
            'perKategori' => $perKategori,
            'pengeluaran' => $pengeluaran,
            'produksi' => $produksi,
            'retur' => $retur,
            'stok' => $this->stokAkhirPeriode($akhir),
        ];
    }

    private function stokAkhirPeriode(Carbon $akhir): array
    {
        $setelah = $akhir->copy()->addDay()->startOfDay();

        $masukSetelah = BahanMasuk::where('tanggal_masuk', '>=', $setelah)
            ->groupBy('id_bahan')->selectRaw('id_bahan, SUM(jumlah) AS total')
            ->pluck('total', 'id_bahan');
        $pakaiSetelah = PemakaianBahan::where('tanggal', '>=', $setelah->toDateString())
            ->groupBy('id_bahan')->selectRaw('id_bahan, SUM(jumlah_dipakai) AS total')
            ->pluck('total', 'id_bahan');

        return Bahan::orderBy('id')->get()->map(function (Bahan $b) use ($masukSetelah, $pakaiSetelah) {
            $stok = round((float) $b->stok_saat_ini
                - (float) ($masukSetelah[$b->id] ?? 0)
                + (float) ($pakaiSetelah[$b->id] ?? 0), 2);

            return [
                'nama' => $b->nama_bahan,
                'satuan' => $b->satuan,
                'stok' => $stok,
                'batas' => (float) $b->batas_minimum,
                'status' => $stok < (float) $b->batas_minimum ? 'Menipis' : 'Aman',
            ];
        })->all();
    }
}