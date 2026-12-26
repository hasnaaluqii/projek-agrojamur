<?php

namespace App\Http\Controllers\Farm;

use App\Http\Controllers\Controller;
use App\Http\Requests\Farm\SimpanChecklistRequest;
use App\Models\ChecklistPerawatan;
use App\Models\Kumbung;
use App\Models\PengecekanKumbung;
use App\Models\SopPerawatan;
use App\Services\SopEvaluator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ChecklistPerawatanController extends Controller
{
    private const SOP_PRIORITAS_PANAS = ['penyiraman', 'sirkulasi'];

    public function __construct(private SopEvaluator $sop)
    {
    }

    public function index(Request $request): View
    {
        $daftarKumbung = Kumbung::orderBy('nama_kumbung')->get();
        abort_if($daftarKumbung->isEmpty(), 404, 'Data kumbung belum tersedia.');

        $kumbung = $daftarKumbung->firstWhere('id', (int) $request->query('kumbung'))
            ?? $daftarKumbung->first();

        $sesiKe = in_array((int) $request->query('sesi'), [1, 2], true)
            ? (int) $request->query('sesi')
            : $this->sop->sesiSekarang();

        $kondisi = PengecekanKumbung::where('id_kumbung', $kumbung->id)
            ->whereDate('waktu_cek', today())
            ->selectRaw('AVG(suhu_celsius) AS suhu, AVG(kelembapan_persen) AS kelembapan, COUNT(*) AS jumlah')
            ->first();

        $adaKondisi = (int) $kondisi->jumlah > 0;
        $suhuRata = $adaKondisi ? round((float) $kondisi->suhu, 1) : null;
        $kelembapanRata = $adaKondisi ? round((float) $kondisi->kelembapan, 1) : null;
        $suhuPanas = $adaKondisi && $suhuRata > $this->sop->suhuMax();

        $daftarSop = SopPerawatan::orderBy('id')->get();

        $checklist = ChecklistPerawatan::where('id_kumbung', $kumbung->id)
            ->whereDate('tanggal', today())
            ->where('sesi_ke', $sesiKe)
            ->get()
            ->keyBy('id_sop');

        $tugas = $daftarSop->map(fn (SopPerawatan $s, int $i) => [
            'sop'       => $s,
            'ikon'      => $this->ikonSop($s->nama_sop, $i),
            'checklist' => $checklist->get($s->id),
            'jadwal'    => $this->sop->jadwalSesi($s->jadwal, $sesiKe),
            'prioritas' => $suhuPanas && $this->isSopPrioritas($s->nama_sop),
        ])

        ->sortByDesc('prioritas')->values();

        $jumlahSelesai = $checklist->where('status', 'Selesai')->count();
        $totalTugas = $daftarSop->count();

        return view('farm.perawatan.index', [
            'daftarKumbung'  => $daftarKumbung,
            'kumbung'        => $kumbung,
            'sesiKe'         => $sesiKe,
            'labelSesi'      => $this->sop->labelSesi($sesiKe),
            'sesiTerbuka'    => $this->sop->sesiTerbuka($sesiKe),
            'mulaiSesi'      => $this->sop->mulaiSesi($sesiKe),
            'adaKondisi'     => $adaKondisi,
            'suhuRata'       => $suhuRata,
            'kelembapanRata' => $kelembapanRata,
            'optimal'        => $adaKondisi && $this->sop->optimal($suhuRata, $kelembapanRata),
            'suhuPanas'      => $suhuPanas,
            'tugas'          => $tugas,
            'jumlahSelesai'  => $jumlahSelesai,
            'totalTugas'     => $totalTugas,
            'persenSelesai'  => $totalTugas > 0 ? (int) round($jumlahSelesai / $totalTugas * 100) : 0,
            'sudahDisimpan'  => $checklist->isNotEmpty(),
        ]);
    }

    public function store(SimpanChecklistRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $idKumbung = (int) $data['id_kumbung'];
        $sesiKe = (int) $data['sesi_ke'];
        $tanggal = today()->toDateString();

        $jumlahSelesai = DB::transaction(function () use ($data, $idKumbung, $sesiKe, $tanggal, $request) {
            $selesai = 0;

            foreach (SopPerawatan::orderBy('id')->get() as $sop) {
                $status = $data['status'][$sop->id];

                $baris = ChecklistPerawatan::where([
                    'id_sop'     => $sop->id,
                    'id_kumbung' => $idKumbung,
                    'sesi_ke'    => $sesiKe,
                ])->whereDate('tanggal', $tanggal)->lockForUpdate()->first();

                $jamSelesai = $status === 'Selesai'
                    ? (($baris && $baris->status === 'Selesai' && $baris->jam_selesai) ? $baris->jam_selesai : now()->format('H:i:s'))
                    : null;

                $nilai = [
                    'id_pengguna' => $request->user()->id,
                    'status'      => $status,
                    'jam_selesai' => $jamSelesai,
                ];

                if ($baris) {
                    $baris->update($nilai);
                } else {
                    ChecklistPerawatan::create($nilai + [
                        'id_sop'     => $sop->id,
                        'id_kumbung' => $idKumbung,
                        'tanggal'    => $tanggal,
                        'sesi_ke'    => $sesiKe,
                    ]);
                }

                $selesai += $status === 'Selesai' ? 1 : 0;
            }

            return $selesai;
        });

        $total = SopPerawatan::count();
        $redirect = redirect()->route('farm.perawatan', ['kumbung' => $idKumbung, 'sesi' => $sesiKe]);

        return $jumlahSelesai < $total
            ? $redirect->with('warning', "Checklist disimpan sebagian ({$jumlahSelesai} dari {$total} tugas selesai).")
            : $redirect->with('success', 'Checklist perawatan berhasil disimpan. Semua tugas selesai!');
    }

    private function isSopPrioritas(string $namaSop): bool
    {
        return str_contains(mb_strtolower($namaSop), self::SOP_PRIORITAS_PANAS[0])
            || str_contains(mb_strtolower($namaSop), self::SOP_PRIORITAS_PANAS[1]);
    }

    private function ikonSop(string $namaSop, int $urutan): array
    {
        $nama = mb_strtolower($namaSop);

        return match (true) {
            str_contains($nama, 'siram')    => ['icon' => 'droplets',     'warna' => 'mint'],
            str_contains($nama, 'sirkulasi')=> ['icon' => 'wind',         'warna' => 'teal'],
            str_contains($nama, 'steril')   => ['icon' => 'shield-check', 'warna' => 'lime'],
            str_contains($nama, 'cahaya')   => ['icon' => 'sun',          'warna' => 'amber'],
            default => ['icon' => 'clipboard-check', 'warna' => ['mint', 'teal', 'lime', 'amber'][$urutan % 4]],
        };
    }
}