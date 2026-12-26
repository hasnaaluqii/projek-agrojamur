<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\Bahan;
use App\Models\Pesanan;
use App\Models\Retur;
use App\Models\TransaksiKas;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class PantauKantorController extends Controller
{
    public function index(): View
    {
        $kasHariIni = $this->arusKas(today());
        $kasKemarin = $this->arusKas(today()->subDay());

        $pesananHariIni = Pesanan::whereDate('tanggal_pesan', today())
            ->selectRaw("COUNT(*) AS jumlah, COALESCE(SUM(jumlah_kg), 0) AS kg,
                         COALESCE(SUM(CASE WHEN status_bayar = 'Belum' THEN 1 ELSE 0 END), 0) AS belum")
            ->first();

        $bahan = Bahan::orderBy('id')->get();

        // Bahan paling menipis = rasio stok ÷ batas minimum terkecil
        $palingMenipis = $bahan
            ->filter(fn (Bahan $b) => (float) $b->batas_minimum > 0)
            ->sortBy(fn (Bahan $b) => (float) $b->stok_saat_ini / (float) $b->batas_minimum)
            ->first();
        // Kartu "Bahan Baku & Kemasan": plastik baglog ditonjolkan, bahan lain sebagai chip
        $kemasan = $bahan->first(fn (Bahan $b) => str_contains(mb_strtolower($b->nama_bahan), 'plastik'));

        return view('owner.pantau-kantor.index', [
            'kas' => $kasHariIni,
            'trenMasuk' => persen_perubahan($kasHariIni['masuk'], $kasKemarin['masuk']),
            'kemarinKosong' => $kasKemarin['masuk'] == 0.0,
            'pesananHariIni' => [
                'jumlah' => (int) $pesananHariIni->jumlah,
                'kg' => (float) $pesananHariIni->kg,
                'belum' => (int) $pesananHariIni->belum,
            ],
            'returHariIni' => Retur::whereDate('tanggal_retur', today())->count(),
            'belumLunas' => [
                'jumlah' => Pesanan::where('status_bayar', 'Belum')->count(),
                'nilai' => (float) Pesanan::where('status_bayar', 'Belum')->sum('total_harga'),
            ],
            'bahan' => $bahan,
            'jumlahMenipis' => $bahan->filter(fn (Bahan $b) => $b->isMenipis())->count(),
            'palingMenipis' => $palingMenipis,
            'kemasan' => $kemasan,
            'bahanLain' => $bahan->reject(fn (Bahan $b) => $kemasan && $b->id === $kemasan->id)->values(),
            'returTerbaru' => Retur::with('pengguna')->orderByDesc('tanggal_retur')->orderByDesc('id')->limit(5)->get(),
        ]);
    }

    /** @return array{masuk: float, keluar: float, bersih: float, transaksi: int} */
    private function arusKas(Carbon $tanggal): array
    {
        $r = TransaksiKas::whereDate('waktu_transaksi', $tanggal)->selectRaw(
            "COUNT(*) AS transaksi,
             COALESCE(SUM(CASE WHEN jenis_arus = 'Masuk' THEN nominal ELSE 0 END), 0) AS masuk,
             COALESCE(SUM(CASE WHEN jenis_arus = 'Keluar' THEN nominal ELSE 0 END), 0) AS keluar"
        )->first();
        $masuk = (float) $r->masuk;
        $keluar = (float) $r->keluar;

        return ['masuk' => $masuk, 'keluar' => $keluar, 'bersih' => $masuk - $keluar, 'transaksi' => (int) $r->transaksi];
    }
}