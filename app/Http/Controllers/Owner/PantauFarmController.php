<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\ChecklistPerawatan;
use App\Models\Kumbung;
use App\Models\PengecekanKumbung;
use App\Models\ProduksiHarian;
use App\Models\SesiKukusan;
use App\Models\SopPerawatan;
use App\Services\SopEvaluator;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

/**
 * Pantau Farm (Dashboard Pemilik – Rangkuman Farm) – fitur pendukung Anggota 2.
 * Route: routes/owner.php, grup middleware ['auth', 'role:owner'].
 *
 * Semua angka diambil dari database (produksi Anggota 2, pengecekan/kukusan/checklist
 * Anggota 3). Tidak ada data kehadiran pekerja.
 */
class PantauFarmController extends Controller
{
    public function __construct(private SopEvaluator $sop)
    {
    }

    public function index(): View
    {
        $hariIni = $this->rekap(today());
        $kemarin = $this->rekap(today()->subDay());

        // Pengecekan terakhir per kumbung hari ini
        $cekHariIni = PengecekanKumbung::with('kumbung')
            ->whereDate('waktu_cek', today())
            ->orderByDesc('waktu_cek')->orderByDesc('id')
            ->get();
        $terakhirPerKumbung = $cekHariIni->unique('id_kumbung')->values();

        $kumbungPanas = $terakhirPerKumbung
            ->filter(fn (PengecekanKumbung $c) => ! $c->sudah_disiram
                && $this->sop->perluDisiram($c->suhu_celsius, $c->kelembapan_persen))
            ->sortBy(fn ($c) => $c->kumbung?->nama_kumbung)
            ->values();

        // Kepatuhan SOP hari ini: satu SOP dianggap selesai jika sudah dicentang Selesai
        // di salah satu kumbung/sesi hari ini; jam yang tampil = jam selesai paling awal.
        $selesaiHariIni = ChecklistPerawatan::whereDate('tanggal', today())
            ->where('status', 'Selesai')
            ->get()
            ->groupBy('id_sop');

        $kepatuhan = SopPerawatan::orderBy('id')->get()->map(function (SopPerawatan $s) use ($selesaiHariIni) {
            $baris = $selesaiHariIni->get($s->id);
            $jam = $baris?->pluck('jam_selesai')->filter()->sort()->first();

            return [
                'sop' => $s,
                'selesai' => (bool) $baris,
                'jam' => $jam ? substr((string) $jam, 0, 5) : null,
                'kumbung' => $baris?->pluck('id_kumbung')->unique()->count() ?? 0,
            ];
        });

        // Panen 7 hari terakhir (termasuk hari ini)
        $awal = today()->subDays(6);
        $perHari = ProduksiHarian::whereDate('tanggal', '>=', $awal)
            ->selectRaw('DATE(tanggal) AS tgl, SUM(berat_panen_kg) AS panen')
            ->groupBy('tgl')
            ->pluck('panen', 'tgl');
        $mingguan = collect(range(0, 6))->map(function (int $i) use ($awal, $perHari) {
            $tgl = $awal->copy()->addDays($i);

            return ['tanggal' => $tgl, 'panen' => (float) ($perHari[$tgl->toDateString()] ?? 0)];
        });

        return view('owner.pantau-farm.index', [
            'hariIni' => $hariIni,
            'trenPanen' => persen_perubahan($hariIni['panen'], $kemarin['panen']),
            'kumbungAktif' => Kumbung::aktif()->count(),
            'totalKumbung' => Kumbung::count(),
            'cekTerakhir' => $cekHariIni->first(),
            'jumlahDicek' => $terakhirPerKumbung->count(),
            'kumbungPanas' => $kumbungPanas,
            'sesi' => SesiKukusan::aktif()->latest('waktu_mulai')->first(),
            'kepatuhan' => $kepatuhan,
            'jumlahPatuh' => $kepatuhan->where('selesai', true)->count(),
            'mingguan' => $mingguan,
            'puncakMinggu' => $mingguan->sortByDesc('panen')->first(),
            'sop' => $this->sop,
        ]);
    }

    /** @return array{baru: int, rusak: int, bagus: int, panen: float, efisiensi: ?float, persenAfkir: ?float} */
    private function rekap(Carbon $tanggal): array
    {
        $r = ProduksiHarian::whereDate('tanggal', $tanggal)->selectRaw(
            'COALESCE(SUM(jumlah_baglog_baru), 0) AS baru, COALESCE(SUM(jumlah_baglog_rusak), 0) AS rusak,
             COALESCE(SUM(berat_panen_kg), 0) AS panen'
        )->first();

        $baru = (int) $r->baru;
        $rusak = (int) $r->rusak;
        $bagus = max(0, $baru - $rusak);

        return [
            'baru' => $baru,
            'rusak' => $rusak,
            'bagus' => $bagus,
            'panen' => (float) $r->panen,
            'efisiensi' => $baru > 0 ? round($bagus / $baru * 100, 1) : null,
            'persenAfkir' => $baru > 0 ? round(min($rusak, $baru) / $baru * 100, 1) : null,
        ];
    }
}