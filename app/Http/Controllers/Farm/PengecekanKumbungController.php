<?php

namespace App\Http\Controllers\Farm;

use App\Http\Controllers\Controller;
use App\Http\Requests\Farm\StorePengecekanRequest;
use App\Http\Requests\Farm\UpdatePengecekanRequest;
use App\Models\Kumbung;
use App\Models\PengecekanKumbung;
use App\Models\SesiKukusan;
use App\Services\SopEvaluator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PengecekanKumbungController extends Controller
{
    public function __construct(private SopEvaluator $sop)
    {
    }

    public function create(Request $request): View
    {
        $daftarKumbung = Kumbung::orderBy('nama_kumbung')->get();
        abort_if($daftarKumbung->isEmpty(), 404, 'Data kumbung belum tersedia.');

        $kumbung = $daftarKumbung->firstWhere('id', (int) $request->query('kumbung'))
            ?? $daftarKumbung->first();

        $terakhirHariIni = PengecekanKumbung::whereDate('waktu_cek', today())
            ->orderByDesc('waktu_cek')->orderByDesc('id')
            ->get()
            ->unique('id_kumbung')
            ->keyBy('id_kumbung');

        $gridStatus = $daftarKumbung->map(fn (Kumbung $k) => [
            'kumbung' => $k,
            'status'  => $this->statusGrid($terakhirHariIni->get($k->id)),
        ]);

        $cekTerakhir = $terakhirHariIni->get($kumbung->id);

        $acuan = $cekTerakhir ?? PengecekanKumbung::where('id_kumbung', $kumbung->id)
            ->latest('waktu_cek')->first();

        $sesi = SesiKukusan::aktif()->with('pengguna')->latest('waktu_mulai')->first();

        return view('farm.suhu.index', [
            'daftarKumbung' => $daftarKumbung,
            'kumbung'       => $kumbung,
            'gridStatus'    => $gridStatus,
            'cekTerakhir'   => $cekTerakhir,
            'perluSiram'    => $cekTerakhir && $this->sop->perluDisiram($cekTerakhir->suhu_celsius, $cekTerakhir->kelembapan_persen),
            'suhuAwal'      => $acuan ? (float) $acuan->suhu_celsius : 26,
            'kelembapanAwal'=> $acuan ? (float) $acuan->kelembapan_persen : 85,
            'riwayatHariIni'=> PengecekanKumbung::with('pengguna')
                ->where('id_kumbung', $kumbung->id)
                ->whereDate('waktu_cek', today())
                ->latest('waktu_cek')->limit(5)->get(),
            'sesi'          => $sesi,
            'sop'           => $this->sop,
        ]);
    }

    public function index(Request $request): View
    {
        $filter = $request->validate([
            'id_kumbung' => ['nullable', 'integer', 'exists:kumbung,id'],
            'tanggal'    => ['nullable', 'date_format:Y-m-d'],
        ], [
            'id_kumbung.exists'   => 'Kumbung yang dipilih tidak terdaftar.',
            'tanggal.date_format' => 'Format tanggal harus TTTT-BB-HH.',
        ]);

        $data = PengecekanKumbung::with(['kumbung', 'pengguna'])
            ->when($filter['id_kumbung'] ?? null, fn ($q, $id) => $q->where('id_kumbung', $id))
            ->when($filter['tanggal'] ?? null, fn ($q, $tgl) => $q->whereDate('waktu_cek', $tgl))
            ->orderByDesc('waktu_cek')->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('farm.pengecekan.index', [
            'data'          => $data,
            'filter'        => $filter,
            'daftarKumbung' => Kumbung::orderBy('nama_kumbung')->get(),
            'sop'           => $this->sop,
        ]);
    }

    public function store(StorePengecekanRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $cek = PengecekanKumbung::create([
            'id_kumbung'        => $data['id_kumbung'],
            'id_pengguna'       => $request->user()->id,
            'waktu_cek'         => now(),
            'suhu_celsius'      => $data['suhu_celsius'],
            'kelembapan_persen' => $data['kelembapan_persen'],
            'sudah_disiram'     => false,
            'waktu_siram'       => null,
        ]);
        $cek->load('kumbung');

        $redirect = redirect()->route('farm.suhu', ['kumbung' => $cek->id_kumbung]);

        if ($this->sop->perluDisiram($cek->suhu_celsius, $cek->kelembapan_persen)) {
            return $redirect->with('warning', $cek->kumbung->nama_kumbung.' perlu disiram sekarang!');
        }

        return $redirect->with('success', 'Pengecekan '.$cek->kumbung->nama_kumbung.' berhasil disimpan.');
    }

    public function edit(PengecekanKumbung $pengecekan): View
    {
        return view('farm.pengecekan.edit', [
            'cek'           => $pengecekan->load(['kumbung', 'pengguna']),
            'daftarKumbung' => Kumbung::orderBy('nama_kumbung')->get(),
            'sop'           => $this->sop,
        ]);
    }

    public function update(UpdatePengecekanRequest $request, PengecekanKumbung $pengecekan): RedirectResponse
    {
        $data = $request->validated();
        $disiram = $data['sudah_disiram'] === '1';

        $waktuSiram = null;
        if ($disiram) {
            $waktuSiram = ! empty($data['waktu_siram'])
                ? Carbon::parse($data['waktu_siram'])
                : ($pengecekan->waktu_siram ?? now());
        }

        $pengecekan->update([
            'id_kumbung'        => $data['id_kumbung'],
            'waktu_cek'         => Carbon::parse($data['waktu_cek']),
            'suhu_celsius'      => $data['suhu_celsius'],
            'kelembapan_persen' => $data['kelembapan_persen'],
            'sudah_disiram'     => $disiram,
            'waktu_siram'       => $waktuSiram,
        ]);

        $filter = array_filter($request->only(['kembali_kumbung', 'kembali_tanggal', 'kembali_page']));

        return redirect()
            ->route('farm.pengecekan.index', [
                'id_kumbung' => $filter['kembali_kumbung'] ?? null,
                'tanggal'    => $filter['kembali_tanggal'] ?? null,
                'page'       => $filter['kembali_page'] ?? null,
            ])
            ->with('success', 'Data pengecekan berhasil diperbarui.');
    }

    public function destroy(PengecekanKumbung $pengecekan): RedirectResponse
    {
        $nama = $pengecekan->kumbung->nama_kumbung;
        $pengecekan->delete();

        return back(fallback: route('farm.pengecekan.index'))
            ->with('success', 'Data pengecekan '.$nama.' berhasil dihapus.');
    }

    public function siram(PengecekanKumbung $pengecekan): RedirectResponse
    {
        $hasil = DB::transaction(function () use ($pengecekan) {
            $cek = PengecekanKumbung::whereKey($pengecekan->id)->lockForUpdate()->first();

            if ($cek->sudah_disiram) {
                return 'sudah';
            }

            if (! $this->sop->perluDisiram($cek->suhu_celsius, $cek->kelembapan_persen)) {
                return 'tidak_perlu';
            }

            $cek->update(['sudah_disiram' => true, 'waktu_siram' => now()]);

            return 'ok';
        });

        $redirect = redirect()->route('farm.suhu', ['kumbung' => $pengecekan->id_kumbung]);

        return match ($hasil) {
            'sudah'       => $redirect->with('warning', 'Kumbung ini sudah ditandai disiram sebelumnya.'),
            'tidak_perlu' => $redirect->with('warning', 'Kondisi kumbung masih sesuai SOP, tidak perlu disiram.'),
            default       => $redirect->with('success', $pengecekan->kumbung->nama_kumbung.' telah disiram.'),
        };
    }

    private function statusGrid(?PengecekanKumbung $cek): array
    {
        if (! $cek) {
            return ['kode' => 'belum', 'label' => 'Belum dicek'];
        }

        if ($this->sop->perluDisiram($cek->suhu_celsius, $cek->kelembapan_persen)) {
            return $cek->sudah_disiram
                ? ['kode' => 'disiram', 'label' => 'Telah Disiram']
                : ['kode' => 'siram', 'label' => 'Perlu Disiram'];
        }

        return ['kode' => 'normal', 'label' => 'Normal'];
    }
}