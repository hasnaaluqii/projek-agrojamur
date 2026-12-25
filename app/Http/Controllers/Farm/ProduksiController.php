<?php

namespace App\Http\Controllers\Farm;

use App\Http\Controllers\Controller;
use App\Http\Requests\Farm\StoreProduksiRequest;
use App\Http\Requests\Farm\UpdateProduksiRequest;
use App\Models\Bahan;
use App\Models\PengecekanKumbung;
use App\Models\ProduksiHarian;
use App\Services\SopEvaluator;
use App\Services\StokService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * CRUD Produksi Harian (Anggota 2) – layar "Baglog & Panen".
 * Route: routes/farm.php, grup middleware ['auth', 'role:farm,owner'].
 *
 * create GET /farm/panen (alias /farm/produksi/create) → hero panen + Input Harian Petani
 * index GET /farm/produksi → Riwayat Produksi (filter rentang tanggal)
 * store POST /farm/produksi
 * edit GET /farm/produksi/{produksi}/edit
 * update PUT /farm/produksi/{produksi}
 * destroy DELETE /farm/produksi/{produksi}
 *
 * Stok bahan baku dipotong/dikembalikan lewat StokService (Anggota 5 memakai service yang sama).
 * Semua perubahan produksi + stok berada dalam satu DB::transaction(); StokService memakai
 * lockForUpdate() pada baris bahan, dan baris produksi yang diedit/dihapus juga dikunci.
 */
class ProduksiController extends Controller
{
    public function __construct(private StokService $stok, private SopEvaluator $sop)
    {
    }

    /** Layar "Baglog & Panen": ringkasan hari ini, form input harian, riwayat hari ini. */
    public function create(): View
    {
        $hariIni = $this->rekapTanggal(today());
        $kemarin = $this->rekapTanggal(today()->subDay());

        $bahan = Bahan::orderBy('id')->get();

        return view('farm.produksi.create', [
            'hariIni' => $hariIni,
            'trenPanen' => persen_perubahan($hariIni['panen'], $kemarin['panen']),
            'kemarinKosong' => $kemarin['panen'] == 0.0,
            'bahan' => $bahan,
            'adaPeringatan' => $bahan->contains(fn (Bahan $b) => $b->isMenipis()) || $this->adaKumbungPerluSiram(),
            'riwayatHariIni'=> ProduksiHarian::with('pengguna')
                ->whereDate('tanggal', today())
                ->latest('created_at')->latest('id')
                ->get(),
        ]);
    }

    /** Riwayat Produksi dengan filter rentang tanggal. */
    public function index(Request $request): View
    {
        $filter = $request->validate([
            'tanggal_dari' => ['nullable', 'date_format:Y-m-d'],
            'tanggal_sampai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:tanggal_dari'],
        ], [
            'tanggal_dari.date_format' => 'Format tanggal awal harus TTTT-BB-HH.',
            'tanggal_sampai.date_format' => 'Format tanggal akhir harus TTTT-BB-HH.',
            'tanggal_sampai.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
        ]);

        $query = ProduksiHarian::query()
            ->when($filter['tanggal_dari'] ?? null, fn ($q, $tgl) => $q->whereDate('tanggal', '>=', $tgl))
            ->when($filter['tanggal_sampai'] ?? null, fn ($q, $tgl) => $q->whereDate('tanggal', '<=', $tgl));

        // Total periode dihitung di database dari data yang sama dengan daftar
        $total = (clone $query)->selectRaw(
            'COUNT(*) AS jumlah, COALESCE(SUM(jumlah_baglog_baru), 0) AS baru,
             COALESCE(SUM(jumlah_baglog_rusak), 0) AS rusak, COALESCE(SUM(berat_panen_kg), 0) AS panen'
        )->first();

        $data = $query->with('pengguna')
            ->orderByDesc('tanggal')->orderByDesc('created_at')->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $baru = (int) $total->baru;
        $rusak = (int) $total->rusak;

        return view('farm.produksi.index', [
            'data' => $data,
            'filter' => $filter,
            'total' => [
                'baru' => $baru,
                'rusak' => $rusak,
                'bagus' => max(0, $baru - $rusak),
                'panen' => (float) $total->panen,
                'efisiensi' => $baru > 0 ? round(max(0, $baru - $rusak) / $baru * 100, 1) : null,
            ],
        ]);
    }

    public function store(StoreProduksiRequest $request): RedirectResponse
    {
        $data = $request->validated();
        // Jika stok kurang, StokService melempar ValidationException → transaksi dibatalkan
        // (produksi tidak tersimpan) dan pengguna kembali ke form dengan daftar bahan yang kurang.
        $produksi = DB::transaction(function () use ($data, $request) {
            $produksi = ProduksiHarian::create([
                'id_pengguna' => $request->user()->id,
                'tanggal' => today(), // tanggal dari server, bukan browser
                'jumlah_baglog_baru' => (int) $data['jumlah_baglog_baru'],
                'jumlah_baglog_rusak' => (int) $data['jumlah_baglog_rusak'],
                'berat_panen_kg' => $data['berat_panen_kg'],
            ]);

            $this->stok->kurangiUntukProduksi($produksi);

            return $produksi;
        });

        $pesan = 'Data produksi berhasil disimpan.';
        if ($produksi->jumlah_baglog_baru > 0) {
            $pesan .= ' Stok bahan dipotong untuk '.angka($produksi->jumlah_baglog_baru).' baglog.';
        }

        return redirect()->route('farm.panen')->with('success', $pesan);
    }

    public function edit(ProduksiHarian $produksi): View
    {
        return view('farm.produksi.edit', [
            'produksi' => $produksi->load(['pengguna', 'pemakaianBahan.bahan']),
            'bahan' => Bahan::orderBy('id')->get(),
        ]);
    }

    /**
     * Edit produksi dalam satu transaksi:
     * kembalikan stok dari pemakaian lama → hapus pemakaian lama → simpan nilai baru →
     * hitung ulang pemakaian dan potong stok. Jika stok tidak cukup, semua dibatalkan.
     */
    public function update(UpdateProduksiRequest $request, ProduksiHarian $produksi): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($produksi, $data) {
            $terkunci = ProduksiHarian::whereKey($produksi->id)->lockForUpdate()->firstOrFail();

            $this->stok->kembalikanDariProduksi($terkunci);

            $terkunci->update([
                'tanggal' => Carbon::parse($data['tanggal']),
                'jumlah_baglog_baru' => (int) $data['jumlah_baglog_baru'],
                'jumlah_baglog_rusak' => (int) $data['jumlah_baglog_rusak'],
                'berat_panen_kg' => $data['berat_panen_kg'],
            ]);

            $this->stok->kurangiUntukProduksi($terkunci);
        });

        $kembali = array_filter($request->only(['kembali_dari', 'kembali_sampai', 'kembali_page']));

        return redirect()
            ->route('farm.produksi.index', [
                'tanggal_dari' => $kembali['kembali_dari'] ?? null,
                'tanggal_sampai' => $kembali['kembali_sampai'] ?? null,
                'page' => $kembali['kembali_page'] ?? null,
            ])
            ->with('success', 'Data produksi '.tanggal_id($data['tanggal']).' berhasil diperbarui. Stok bahan dihitung ulang.');
    }

    /** Hapus produksi: kembalikan stok, hapus pemakaian, lalu hapus produksi (satu transaksi). */
    public function destroy(ProduksiHarian $produksi): RedirectResponse
    {
        $tanggal = tanggal_id($produksi->tanggal);

        DB::transaction(function () use ($produksi) {
            $terkunci = ProduksiHarian::whereKey($produksi->id)->lockForUpdate()->firstOrFail();

            $this->stok->kembalikanDariProduksi($terkunci);
            $terkunci->delete();
        });
        return back(fallback: route('farm.produksi.index'))
            ->with('success', 'Data produksi '.$tanggal.' dihapus. Stok bahan dikembalikan.');
    }

    /**
     * Total produksi satu tanggal (semua catatan hari itu).
     *
     * @return array{baru: int, rusak: int, bagus: int, panen: float, efisiensi: ?float, jumlah: int}
     */
    private function rekapTanggal(Carbon $tanggal): array
    {
        $r = ProduksiHarian::whereDate('tanggal', $tanggal)->selectRaw(
            'COUNT(*) AS jumlah, COALESCE(SUM(jumlah_baglog_baru), 0) AS baru,
             COALESCE(SUM(jumlah_baglog_rusak), 0) AS rusak, COALESCE(SUM(berat_panen_kg), 0) AS panen'
        )->first();

        $baru = (int) $r->baru;
        $rusak = (int) $r->rusak;
        $bagus = max(0, $baru - $rusak);

        return [
            'jumlah' => (int) $r->jumlah,
            'baru' => $baru,
            'rusak' => $rusak,
            'bagus' => $bagus,
            'panen' => (float) $r->panen,
            'efisiensi' => $baru > 0 ? round($bagus / $baru * 100, 1) : null,
        ];
    }

    /** Ada kumbung yang pengecekan terakhirnya hari ini melewati SOP dan belum disiram? */
    private function adaKumbungPerluSiram(): bool
    {
        return PengecekanKumbung::whereDate('waktu_cek', today())
            ->orderByDesc('waktu_cek')->orderByDesc('id')
            ->get()
            ->unique('id_kumbung')
            ->contains(fn (PengecekanKumbung $c) => ! $c->sudah_disiram
                && $this->sop->perluDisiram($c->suhu_celsius, $c->kelembapan_persen));
    }
}