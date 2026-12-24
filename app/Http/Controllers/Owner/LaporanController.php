<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Http\Requests\Owner\LaporanRequest;
use App\Services\LaporanService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class LaporanController extends Controller
{
    public function __construct(private LaporanService $laporan)
    {
    }

    public function index(LaporanRequest $request): View
    {
        return view('owner.laporan.index', [
            'rekap' => $this->laporan->rekapBulanan($request->tahun(), $request->bulan()),
            'pilihanTahun'=> range(now()->year, LaporanRequest::TAHUN_AWAL),
        ]);
    }

    public function pdf(LaporanRequest $request): Response
    {
        $rekap = $this->laporan->rekapBulanan($request->tahun(), $request->bulan());

        $logo = public_path('images/logo-oyster.png');

        $pdf = Pdf::loadView('reports.laporan-bulanan', [
            'rekap' => $rekap,
            'logo' => is_file($logo) ? 'data:image/png;base64,'.base64_encode(file_get_contents($logo)) : null,
            'pencetak' => $request->user()->nama_lengkap,
            'dicetak' => now(),
        ])->setPaper('a4', 'portrait')
            // Hanya huruf yang dipakai yang ditanam ke PDF, agar ukuran berkas kecil
            ->setOption('isFontSubsettingEnabled', true);
        $nama = sprintf('Laporan_AgroJamur_%04d_%02d.pdf', $rekap['tahun'], $rekap['bulan']);

        return $pdf->download($nama);
    }

    public function cetak(LaporanRequest $request): View
    {
        return view('owner.laporan.cetak', [
            'rekap' => $this->laporan->rekapBulanan($request->tahun(), $request->bulan()),
        ]);
    }
}