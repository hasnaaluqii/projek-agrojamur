<?php

namespace App\Http\Controllers\Office;

use App\Http\Controllers\Controller;
use App\Http\Requests\Office\StorePesananRequest;
use App\Http\Requests\Office\UpdatePesananRequest;
use App\Models\Pesanan;
use App\Models\Retur;
use App\Services\KasService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PesananController extends Controller
{
    public function __construct(private KasService $kas)
    {
    }

    public function create(): View
    {
        $hariIni = Pesanan::with(['pengguna', 'transaksiKas'])
            ->whereDate('tanggal_pesan', today())
            ->orderByDesc('tanggal_pesan')->orderByDesc('id')
            ->get();

        return view('office.pesanan.create', [
            'hariIni'     => $hariIni,
            'ringkasan'   => [
                'order' => $hariIni->count(),
                'kg'    => (float) $hariIni->sum('jumlah_kg'),
                'lunas' => (float) $hariIni->where('status_bayar', 'Lunas')->sum('total_harga'),
                'belum' => $hariIni->where('status_bayar', 'Belum')->count(),
            ],
            'hargaAwal'  => (int) config('agro.harga_jamur_per_kg'),
            'belumLunas' => Pesanan::where('status_bayar', 'Belum')->count(),
        ]);
    }

    public function index(Request $request): View
    {
        $filter = $request->validate([
            'q'            => ['nullable', 'string', 'max:100'],
            'tanggal'      => ['nullable', 'date_format:Y-m-d'],
            'status_bayar' => ['nullable', 'in:Lunas,Belum'],
        ], [
            'q.max'               => 'Kata kunci maksimal 100 karakter.',
            'tanggal.date_format' => 'Format tanggal harus TTTT-BB-HH.',
            'status_bayar.in'     => 'Filter status bayar tidak valid.',
        ]);

        $query = Pesanan::query()
            ->when(trim($filter['q'] ?? '') !== '', fn ($q) => $q->where('nama_pembeli', 'like', '%'.addcslashes(trim($filter['q']), '%_\\').'%'))
            ->when($filter['tanggal'] ?? null, fn ($q, $tgl) => $q->whereDate('tanggal_pesan', $tgl))
            ->when($filter['status_bayar'] ?? null, fn ($q, $s) => $q->where('status_bayar', $s));

        $total = (clone $query)->selectRaw(
            "COUNT(*) AS jumlah, COALESCE(SUM(jumlah_kg), 0) AS kg, COALESCE(SUM(total_harga), 0) AS nilai,
             COALESCE(SUM(CASE WHEN status_bayar = 'Lunas' THEN total_harga ELSE 0 END), 0) AS lunas,
             COALESCE(SUM(CASE WHEN status_bayar = 'Belum' THEN total_harga ELSE 0 END), 0) AS belum"
        )->first();

        $data = $query->with(['pengguna', 'transaksiKas'])->withCount('retur')
            ->orderByDesc('tanggal_pesan')->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('office.pesanan.index', [
            'data'   => $data,
            'filter' => $filter,
            'total'  => [
                'jumlah' => (int) $total->jumlah,
                'kg'     => (float) $total->kg,
                'nilai'  => (float) $total->nilai,
                'lunas'  => (float) $total->lunas,
                'belum'  => (float) $total->belum,
            ],
        ]);
    }

    public function store(StorePesananRequest $request): RedirectResponse
    {
        $data = $request->validated();

        [$pesanan, $kas] = DB::transaction(function () use ($data, $request) {
            $pesanan = Pesanan::create([
                'id_pengguna'   => $request->user()->id,
                'tanggal_pesan' => now(), // waktu dari server
                'nama_pembeli'  => $data['nama_pembeli'],
                'jumlah_kg'     => $data['jumlah_kg'],
                'harga_per_kg'  => $data['harga_per_kg'],
                'total_harga'   => $this->hitungTotal($data['jumlah_kg'], $data['harga_per_kg']),
                'metode_kirim'  => $data['metode_kirim'],
                'status_bayar'  => $data['status_bayar'],
            ]);

            Pesanan::whereKey($pesanan->id)->lockForUpdate()->first();

            return [$pesanan, $this->kas->sinkronkanPesanan($pesanan, $request->user()->id)];
        });

        $pesan = 'Pesanan '.$pesanan->nama_pembeli.' ('.angka($pesanan->jumlah_kg).' Kg, '.rupiah($pesanan->total_harga).') tersimpan.';
        $pesan .= $kas === 'dibuat' ? ' Kas masuk dicatat otomatis.' : ' Status bayar: Belum.';

        return redirect()->route('office.pesanan')->with('success', $pesan);
    }

    public function show(Pesanan $pesanan): View
    {
        $pesanan->load(['pengguna', 'transaksiKas.pengguna', 'retur' => fn ($q) => $q->with('pengguna')->orderByDesc('tanggal_retur')]);

        $sudahRetur = (float) $pesanan->retur->where('jenis_retur', 'Jamur')->sum('jumlah');

        return view('office.pesanan.show', [
            'pesanan'    => $pesanan,
            'sudahRetur' => $sudahRetur,
            'sisaRetur'  => max(0, round((float) $pesanan->jumlah_kg - $sudahRetur, 2)),
        ]);
    }

    public function edit(Pesanan $pesanan): View
    {
        $pesanan->load(['pengguna', 'transaksiKas']);

        return view('office.pesanan.edit', [
            'pesanan'    => $pesanan,
            'sudahRetur' => (float) Retur::where('id_pesanan', $pesanan->id)->where('jenis_retur', 'Jamur')->sum('jumlah'),
        ]);
    }

    public function update(UpdatePesananRequest $request, Pesanan $pesanan): RedirectResponse
    {
        $data = $request->validated();

        $kas = DB::transaction(function () use ($data, $request, $pesanan) {
            $terkunci = Pesanan::whereKey($pesanan->id)->lockForUpdate()->firstOrFail();

            $sudahRetur = (float) Retur::where('id_pesanan', $terkunci->id)->where('jenis_retur', 'Jamur')->sum('jumlah');
            if ((float) $data['jumlah_kg'] < $sudahRetur) {
                throw ValidationException::withMessages([
                    'jumlah_kg' => 'Jumlah jamur tidak boleh kurang dari jamur yang sudah diretur ('.angka($sudahRetur).' Kg).',
                ]);
            }

            $tanggalLama = $terkunci->tanggal_pesan->copy();

            $terkunci->update([
                'tanggal_pesan' => Carbon::createFromFormat('Y-m-d\TH:i', $data['tanggal_pesan'])->startOfMinute(),
                'nama_pembeli'  => $data['nama_pembeli'],
                'jumlah_kg'     => $data['jumlah_kg'],
                'harga_per_kg'  => $data['harga_per_kg'],
                'total_harga'   => $this->hitungTotal($data['jumlah_kg'], $data['harga_per_kg']),
                'metode_kirim'  => $data['metode_kirim'],
                'status_bayar'  => $data['status_bayar'],
            ]);

            return $this->kas->sinkronkanPesanan($terkunci, $request->user()->id, $tanggalLama);
        });

        $pesan = 'Pesanan '.$data['nama_pembeli'].' berhasil diperbarui.'.match ($kas) {
            'dibuat'     => ' Kas masuk dicatat otomatis.',
            'diperbarui' => ' Kas masuk disesuaikan.',
            'dihapus'    => ' Kas masuk dihapus karena status Belum.',
            default      => '',
        };

        return redirect()->route('office.pesanan.show', $pesanan)->with('success', $pesan);
    }

    public function lunas(Request $request, Pesanan $pesanan): RedirectResponse
    {
        $berubah = DB::transaction(function () use ($request, $pesanan) {
            $terkunci = Pesanan::whereKey($pesanan->id)->lockForUpdate()->firstOrFail();

            if ($terkunci->status_bayar === 'Lunas') {
                return false;
            }

            $terkunci->update(['status_bayar' => 'Lunas']);

            $this->kas->sinkronkanPesanan($terkunci, $request->user()->id);

            return true;
        });

        return back(fallback: route('office.pesanan.show', $pesanan))->with(
            $berubah ? 'success' : 'warning',
            $berubah
                ? 'Pesanan '.$pesanan->nama_pembeli.' ditandai Lunas. Kas masuk '.rupiah($pesanan->total_harga).' dicatat otomatis.'
                : 'Pesanan ini sudah Lunas sebelumnya.'
        );
    }

    public function destroy(Pesanan $pesanan): RedirectResponse
    {
        $nama = $pesanan->nama_pembeli;

        $hasil = DB::transaction(function () use ($pesanan) {
            $terkunci = Pesanan::whereKey($pesanan->id)->lockForUpdate()->firstOrFail();

            if (Retur::where('id_pesanan', $terkunci->id)->lockForUpdate()->exists()) {
                return false;
            }

            $this->kas->hapusUntukPesanan($terkunci);
            $terkunci->delete();

            return true;
        });

        if (! $hasil) {
            return back(fallback: route('office.pesanan.show', $pesanan))
                ->with('error', 'Hapus data retur pesanan ini terlebih dahulu.');
        }

        $asal = url()->previous();
        $tujuan = preg_match('#/office/pesanan/'.$pesanan->id.'(/|$|\?)#', $asal)
            ? redirect()->route('office.pesanan.index')
            : back(fallback: route('office.pesanan.index'));

        return $tujuan->with('success', 'Pesanan '.$nama.' dan kas masuknya berhasil dihapus.');
    }

    private function hitungTotal(string|float $jumlahKg, string|int $hargaPerKg): string
    {
        return number_format(round((float) $jumlahKg * (int) $hargaPerKg, 2), 2, '.', '');
    }
}