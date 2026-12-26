<?php

namespace App\Services;

use App\Models\Bahan;
use App\Models\PemakaianBahan;
use App\Models\ProduksiHarian;
use App\Models\TransaksiKas;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Query rekap dan data grafik Dashboard Untung (Owner) – Anggota 5.
 * Semua angka dihitung dari database (transaksi_kas, produksi_harian, bahan, pemakaian_bahan).
 * Periode kosong menghasilkan 0 / null, tidak pernah error.
 */
class DashboardService
{
    /** Hari pemakaian bahan yang dirata-rata untuk estimasi stok tahan berapa hari (dokumen acuan bagian 15). */
    public const HARI_PEMAKAIAN = 14;

    public function ringkasan(?Carbon $hariIni = null): array
    {
        $hariIni = ($hariIni ?? today())->copy()->startOfDay();
        $awalBulan = $hariIni->copy()->startOfMonth();
        $awalBulanLalu = $awalBulan->copy()->subMonthNoOverflow();

        $kasBulanIni = $this->kas($awalBulan, $awalBulan->copy()->endOfMonth());
        $kasBulanLalu = $this->kas($awalBulanLalu, $awalBulanLalu->copy()->endOfMonth());

        return [
            'hariIni' => $hariIni,
            'periode' => $awalBulan->locale('id')->translatedFormat('F Y'),
            'kas' => $kasBulanIni,
            'kasLalu' => $kasBulanLalu,
            'trenUntung' => $this->persen($kasBulanIni['untung'], $kasBulanLalu['untung']),
            'keluarTerbesar' => $this->kategoriKeluarTerbesar($awalBulan, $awalBulan->copy()->endOfMonth()),
            'panen' => $this->panenBulan($awalBulan, $hariIni),
            'income' => $this->incomeBulanan($awalBulan, 6),
            'mingguan' => $this->panenMingguan($hariIni),
            'efisiensi' => $this->efisiensi($awalBulan, $hariIni),
            'stokMenipis' => $this->stokMenipis($hariIni),
        ];
    }

    /** @return array{masuk: float, keluar: float, untung: float} */
    private function kas(Carbon $dari, Carbon $sampai): array
    {
        $r = TransaksiKas::whereBetween('waktu_transaksi', [$dari, $sampai])->selectRaw(
            "COALESCE(SUM(CASE WHEN jenis_arus = 'Masuk' THEN nominal ELSE 0 END), 0) AS masuk,
             COALESCE(SUM(CASE WHEN jenis_arus = 'Keluar' THEN nominal ELSE 0 END), 0) AS keluar"
        )->first();

        $masuk = (float) $r->masuk;
        $keluar = (float) $r->keluar;

        return ['masuk' => $masuk, 'keluar' => $keluar, 'untung' => $masuk - $keluar];
    }

    /**
     * Persentase perubahan; pembagi memakai nilai mutlak agar arah tetap benar
     * walaupun bulan lalu rugi. Null jika bulan lalu 0 (ditampilkan "–").
     */
    private function persen(float $baru, float $lama): ?float
    {
        return $lama == 0.0 ? null : round(($baru - $lama) / abs($lama) * 100, 1);
    }

    /** @return array{kategori: string, total: float}|null */
    private function kategoriKeluarTerbesar(Carbon $dari, Carbon $sampai): ? array
    {
        $r = TransaksiKas::where('jenis_arus', 'Keluar')
            ->whereBetween('waktu_transaksi', [$dari, $sampai])
            ->groupBy('kategori')
            ->selectRaw('kategori, SUM(nominal) AS total')
            ->orderByDesc('total')
            ->first();

        return $r ? ['kategori' => $r->kategori, 'total' => (float) $r->total] : null;
    }

    /** Total panen bulan berjalan dan rata-rata per hari (dibagi hari yang sudah berjalan). */
    private function panenBulan(Carbon $awalBulan, Carbon $hariIni): array
    {
        $total = (float) ProduksiHarian::whereBetween('tanggal', [$awalBulan->toDateString(), $hariIni->toDateString()])
            ->sum('berat_panen_kg');
        $hari = (int) $awalBulan->diffInDays($hariIni) + 1;

        return ['total' => $total, 'hari' => $hari, 'rata' => round($total / $hari, 2)];
    }

    /** Uang masuk 6 bulan terakhir (termasuk bulan berjalan), urut dari terlama. */
    private function incomeBulanan(Carbon $awalBulan, int $jumlahBulan): array
    {
        $mulai = $awalBulan->copy()->subMonthsNoOverflow($jumlahBulan - 1);

        $perBulan = TransaksiKas::where('jenis_arus', 'Masuk')
            ->whereBetween('waktu_transaksi', [$mulai, $awalBulan->copy()->endOfMonth()])
            ->selectRaw("DATE_FORMAT(waktu_transaksi, '%Y-%m') AS bulan, SUM(nominal) AS total")
            ->groupBy('bulan')
            ->pluck('total', 'bulan');
        $data = collect(range(0, $jumlahBulan - 1))->map(function (int $i) use ($mulai, $perBulan, $awalBulan) {
            $b = $mulai->copy()->addMonthsNoOverflow($i);

            return [
                'kunci' => $b->format('Y-m'),
                'label' => $b->locale('id')->translatedFormat('M'),
                'nama' => $b->locale('id')->translatedFormat('F Y'),
                'total' => (float) ($perBulan[$b->format('Y-m')] ?? 0),
                'berjalan' => $b->isSameMonth($awalBulan),
            ];
        });

        $sekarang = (float) $data->last()['total'];
        $lalu = (float) $data->get($jumlahBulan - 2)['total'];

        return [
            'data' => $data->values()->all(),
            'total' => (float) $data->sum('total'),
            'tren' => $this->persen($sekarang, $lalu),
            'puncak' => $this->puncak($data, 'total'),
        ];
    }

    /** Panen 7 hari terakhir (termasuk hari ini), urut dari terlama. */
    private function panenMingguan(Carbon $hariIni): array
    {
        $mulai = $hariIni->copy()->subDays(6);

        $perHari = ProduksiHarian::whereBetween('tanggal', [$mulai->toDateString(), $hariIni->toDateString()])
            ->groupBy('tanggal')
            ->selectRaw('tanggal, SUM(berat_panen_kg) AS total')
            ->get()
            ->mapWithKeys(fn ($r) => [Carbon::parse($r->tanggal)->toDateString() => (float) $r->total]);

        $data = collect(range(0, 6))->map(function (int $i) use ($mulai, $perHari, $hariIni) {
            $t = $mulai->copy()->addDays($i);

            return [
                'kunci' => $t->toDateString(),
                'label' => $t->locale('id')->translatedFormat('D'),
                'nama' => $t->locale('id')->translatedFormat('l, j M'),
                'total' => (float) ($perHari[$t->toDateString()] ?? 0),
                'hariIni' => $t->isSameDay($hariIni),
            ];
        });

        return [
            'data' => $data->values()->all(),
            'total' => (float) $data->sum('total'),
            'puncak' => $this->puncak($data, 'total'),
        ];
    }

    /** Baglog berhasil = baru − rusak (tidak negatif), dibagi baru. */
    private function efisiensi(Carbon $awalBulan, Carbon $hariIni): array
    {
        $r = ProduksiHarian::whereBetween('tanggal', [$awalBulan->toDateString(), $hariIni->toDateString()])
            ->selectRaw('COALESCE(SUM(jumlah_baglog_baru), 0) AS baru, COALESCE(SUM(jumlah_baglog_rusak), 0) AS rusak')
            ->first();

        $baru = (int) $r->baru;
        $rusak = (int) $r->rusak;
        $berhasil = max(0, $baru - $rusak);

        return [
            'baru' => $baru,
            'rusak' => $rusak,
            'berhasil' => $berhasil,
            'persen' => $baru > 0 ? round($berhasil / $baru * 100, 1) : null,
        ];
    }

    /**
     * Bahan di bawah batas minimum + estimasi tahan berapa hari
     * = stok ÷ rata-rata pemakaian harian 14 hari terakhir (HARI_PEMAKAIAN). Tanpa pemakaian → estimasi null.
     */
    private function stokMenipis(Carbon $hariIni): Collection
    {
        $mulai = $hariIni->copy()->subDays(self::HARI_PEMAKAIAN - 1);

        $pakai = PemakaianBahan::whereBetween('tanggal', [$mulai->toDateString(), $hariIni->toDateString()])
            ->groupBy('id_bahan')
            ->selectRaw('id_bahan, SUM(jumlah_dipakai) AS total')
            ->pluck('total', 'id_bahan');

        return Bahan::orderBy('id')->get()
            ->filter(fn (Bahan $b) => $b->isMenipis())
            ->map(function (Bahan $b) use ($pakai) {
                $rata = round((float) ($pakai[$b->id] ?? 0) / self::HARI_PEMAKAIAN, 2);

                return [
                    'bahan' => $b,
                    'rata_harian' => $rata,
                    'tahan_hari' => $rata > 0 ? (int) floor((float) $b->stok_saat_ini / $rata) : null,
                ];
            })
            ->sortBy(fn ($s) => $s['tahan_hari'] ?? PHP_INT_MAX)
            ->values();
    }

    /** Item dengan nilai tertinggi (> 0); null jika semua 0. */
    private function puncak(Collection $data, string $kolom): ?array
    {
        $maks = $data->sortByDesc($kolom)->first();

        return $maks && $maks[$kolom] > 0 ? $maks : null;
    }
}