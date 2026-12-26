<?php

namespace App\Http\Controllers\Office;

use App\Http\Controllers\Controller;
use App\Http\Requests\Office\StoreBahanMasukRequest;
use App\Http\Requests\Office\UpdateBahanMasukRequest;
use App\Http\Requests\Office\UpdateBahanRequest;
use App\Models\Bahan;
use App\Models\BahanMasuk;
use App\Models\TransaksiKas;
use App\Services\StokService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

/**
 * Stok Gudang Bahan – Anggota 5.
 * Route: routes/office.php, grup middleware ['auth', 'role:office,owner']
 * (pengaturan bahan tambahan middleware role:owner).
 *
 *   index          GET    /office/stok                        → kartu stok, peringatan menipis, Catat Bahan Masuk (nama: office.stok)
 *   riwayat        GET    /office/stok/riwayat                → pergerakan stok: bahan_masuk (masuk) + pemakaian_bahan (keluar)
 *   storeMasuk     POST   /office/stok/masuk
 *   editMasuk      GET    /office/stok/masuk/{masuk}/edit
 *   updateMasuk    PUT    /office/stok/masuk/{masuk}
 *   destroyMasuk   DELETE /office/stok/masuk/{masuk}
 *   edit / update GET|PUT /office/bahan/{bahan}[/edit]         → batas minimum & takaran (Owner)
 *
 * Semua perubahan stok lewat StokService (DB::transaction + lockForUpdate).
 * Kas pengeluaran Beli Bahan (id_bahan_masuk) dibuat/diubah/dihapus di transaksi yang sama.
 * Foto nota (opsional) disimpan dengan nama acak di storage/app/public/nota; file lama dihapus
 * setelah transaksi berhasil (saat diganti, dihapus, atau catatan bahan masuk dihapus).
 */
class BahanController extends Controller
{
    public const KATEGORI_BELI = 'Beli Bahan';

    public function __construct(private StokService $stok)
    {
    }

    public function index(): View
    {
        $bahan = Bahan::orderBy('id')->get();

        $masukMingguIni = BahanMasuk::where('tanggal_masuk', '>=', today()->subDays(6))
            ->groupBy('id_bahan')->selectRaw('id_bahan, SUM(jumlah) AS total')
            ->pluck('total', 'id_bahan');

        return view('office.stok.index', [
            'bahan'          => $bahan,
            'masukMingguIni' => $masukMingguIni,
            'menipis'        => $bahan->filter(fn (Bahan $b) => $b->isMenipis())->values(),
            'terbaru'        => BahanMasuk::with(['bahan', 'pengguna', 'transaksiKas'])
                ->orderByDesc('tanggal_masuk')->orderByDesc('id')->limit(8)->get(),
        ]);
    }

    /** Riwayat pergerakan stok: gabungan bahan masuk dan pemakaian produksi. */
    public function riwayat(Request $request): View
    {
        $filter = $request->validate([
            'bahan'          => ['nullable', 'integer', 'exists:bahan,id'],
            'tanggal_dari'   => ['nullable', 'date_format:Y-m-d'],
            'tanggal_sampai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:tanggal_dari'],
        ], [
            'bahan.integer'                 => 'Filter bahan tidak valid.',
            'bahan.exists'                  => 'Filter bahan tidak valid.',
            'tanggal_dari.date_format'      => 'Format tanggal awal harus TTTT-BB-HH.',
            'tanggal_sampai.date_format'    => 'Format tanggal akhir harus TTTT-BB-HH.',
            'tanggal_sampai.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal awal.',
        ]);

        $masuk = DB::table('bahan_masuk')->selectRaw(
            "'Masuk' AS arah, id, id_bahan, id_pengguna, tanggal_masuk AS waktu, jumlah, NULL AS id_produksi, foto_nota"
        );
        $keluar = DB::table('pemakaian_bahan')->selectRaw(
            "'Keluar' AS arah, id, id_bahan, id_pengguna, CAST(tanggal AS DATETIME) AS waktu, jumlah_dipakai AS jumlah, id_produksi, NULL AS foto_nota"
        );

        $gabung = DB::query()->fromSub($masuk->unionAll($keluar), 'g')
            ->when($filter['bahan'] ?? null, fn ($q, $b) => $q->where('id_bahan', $b))
            ->when($filter['tanggal_dari'] ?? null, fn ($q, $t) => $q->where('waktu', '>=', $t.' 00:00:00'))
            ->when($filter['tanggal_sampai'] ?? null, fn ($q, $t) => $q->where('waktu', '<=', $t.' 23:59:59'));

        $total = (clone $gabung)->selectRaw(
            "COALESCE(SUM(CASE WHEN arah = 'Masuk' THEN jumlah ELSE 0 END), 0) AS masuk,
             COALESCE(SUM(CASE WHEN arah = 'Keluar' THEN jumlah ELSE 0 END), 0) AS keluar, COUNT(*) AS jumlah"
        )->first();

        $data = $gabung->orderByDesc('waktu')->orderBy('arah')->orderByDesc('id')
            ->paginate(20)->withQueryString();

        $bahan = Bahan::orderBy('id')->get()->keyBy('id');
        $pengguna = \App\Models\User::whereIn('id', collect($data->items())->pluck('id_pengguna')->unique())
            ->pluck('nama_lengkap', 'id');

        return view('office.stok.riwayat', [
            'data'     => $data,
            'filter'   => $filter,
            'bahan'    => $bahan,
            'pengguna' => $pengguna,
            'total'    => ['masuk' => (float) $total->masuk, 'keluar' => (float) $total->keluar, 'jumlah' => (int) $total->jumlah],
            'satuan'   => isset($filter['bahan']) ? $bahan[$filter['bahan']]->satuan : null,
        ]);
    }

    public function storeMasuk(StoreBahanMasukRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $fotoBaru = $this->simpanNota($request);

        try {
            $masuk = DB::transaction(function () use ($data, $request, $fotoBaru) {
                $masuk = $this->stok->tambahStok((int) $data['id_bahan'], (float) $data['jumlah'], $request->user()->id);

                if ($fotoBaru) {
                    $masuk->update(['foto_nota' => $fotoBaru]);
                }

                if ($data['catat_pengeluaran'] === '1') {
                    $this->buatKasBeli($masuk, (int) $data['nominal'], $request->user()->id);
                }

                return $masuk->load('bahan');
            });
        } catch (\Throwable $e) {
            $this->hapusNota($fotoBaru); // simpan gagal → foto yang sudah terunggah tidak dibiarkan
            throw $e;
        }

        $pesan = 'Stok '.$masuk->bahan->nama_bahan.' bertambah '.angka($masuk->jumlah).' '.$masuk->bahan->satuan.'.';
        if ($data['catat_pengeluaran'] === '1') {
            $pesan .= ' Pengeluaran '.rupiah($data['nominal']).' dicatat (Beli Bahan).';
        }

        return redirect()->route('office.stok')->with('success', $pesan);
    }

    public function editMasuk(BahanMasuk $masuk): View
    {
        return view('office.stok.edit-masuk', [
            'masuk' => $masuk->load(['bahan', 'pengguna', 'transaksiKas']),
            'bahan' => Bahan::orderBy('id')->get(),
        ]);
    }

    /**
     * Ubah bahan masuk dalam satu transaksi: koreksi stok (StokService, tolak jika minus),
     * lalu sesuaikan kas pengeluaran (buat / perbarui / hapus).
     */
    public function updateMasuk(UpdateBahanMasukRequest $request, BahanMasuk $masuk): RedirectResponse
    {
        $data = $request->validated();
        $fotoLama = $masuk->foto_nota;
        $fotoBaru = $this->simpanNota($request);
        $hapusFoto = ($data['hapus_foto_nota'] ?? '0') === '1';

        try {
            DB::transaction(function () use ($data, $request, $masuk, $fotoBaru, $hapusFoto) {
                $baru = $this->stok->ubahBahanMasuk(
                    $masuk,
                    (int) $data['id_bahan'],
                    (float) $data['jumlah'],
                    Carbon::createFromFormat('Y-m-d\TH:i', $data['tanggal_masuk'])
                );

                $kas = TransaksiKas::where('id_bahan_masuk', $baru->id)->lockForUpdate()->first();

                if ($data['catat_pengeluaran'] === '1') {
                    if ($kas) {
                        $kas->update([
                            'nominal'         => $data['nominal'],
                            'waktu_transaksi' => $baru->tanggal_masuk,
                            'keterangan'      => $this->keteranganBeli($baru->load('bahan')),
                        ]);
                    } else {
                        $this->buatKasBeli($baru, (int) $data['nominal'], $request->user()->id);
                    }
                } elseif ($kas) {
                    $kas->delete();
                }

                // Foto nota: diganti jika ada unggahan baru, dikosongkan jika diminta dihapus
                if ($fotoBaru) {
                    $baru->update(['foto_nota' => $fotoBaru]);
                } elseif ($hapusFoto) {
                    $baru->update(['foto_nota' => null]);
                }
            });
        } catch (\Throwable $e) {
            $this->hapusNota($fotoBaru);
            throw $e;
        }

        // File lama dihapus hanya setelah transaksi berhasil
        if ($fotoLama && ($fotoBaru || $hapusFoto)) {
            $this->hapusNota($fotoLama);
        }

        return redirect()->route('office.stok')
            ->with('success', 'Catatan bahan masuk berhasil diperbarui. Stok dan pengeluaran disesuaikan.');
    }

    public function destroyMasuk(BahanMasuk $masuk): RedirectResponse
    {
        $masuk->load('bahan');
        $teks = angka($masuk->jumlah).' '.$masuk->bahan?->satuan.' '.$masuk->bahan?->nama_bahan;
        $fotoLama = $masuk->foto_nota;

        DB::transaction(function () use ($masuk) {
            TransaksiKas::where('id_bahan_masuk', $masuk->id)->lockForUpdate()->get()->each->delete();
            $this->stok->hapusBahanMasuk($masuk);
        });

        $this->hapusNota($fotoLama);

        return back(fallback: route('office.stok'))
            ->with('success', 'Bahan masuk '.$teks.' dihapus. Stok dikurangi dan pengeluaran terkait ikut dihapus.');
    }

    /** Pengaturan bahan (Owner): batas minimum & takaran per baglog. */
    public function edit(Bahan $bahan): View
    {
        return view('office.stok.edit-bahan', ['bahan' => $bahan]);
    }

    public function update(UpdateBahanRequest $request, Bahan $bahan): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($bahan, $data) {
            Bahan::whereKey($bahan->id)->lockForUpdate()->firstOrFail()->update([
                'batas_minimum'      => $data['batas_minimum'],
                'takaran_per_baglog' => $data['takaran_per_baglog'],
            ]);
        });

        return redirect()->route('office.stok')
            ->with('success', 'Pengaturan '.$bahan->nama_bahan.' berhasil disimpan.');
    }

    private function buatKasBeli(BahanMasuk $masuk, int $nominal, int $idPengguna): TransaksiKas
    {
        return TransaksiKas::create([
            'id_pengguna'     => $idPengguna,
            'id_pesanan'      => null,
            'id_bahan_masuk'  => $masuk->id,
            'waktu_transaksi' => $masuk->tanggal_masuk,
            'jenis_arus'      => 'Keluar',
            'kategori'        => self::KATEGORI_BELI,
            'nominal'         => $nominal,
            'keterangan'      => $this->keteranganBeli($masuk->loadMissing('bahan')),
        ]);
    }

    /** Simpan foto nota dengan nama acak (store() memakai hash), kembalikan path atau null. */
    private function simpanNota(Request $request): ?string
    {
        return $request->hasFile('foto_nota')
            ? $request->file('foto_nota')->store(BahanMasuk::FOLDER_NOTA, 'public')
            : null;
    }

    /** Hapus file nota di disk public; hanya path di folder nota yang boleh dihapus. */
    private function hapusNota(?string $path): void
    {
        if ($path && str_starts_with($path, BahanMasuk::FOLDER_NOTA.'/') && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }

    private function keteranganBeli(BahanMasuk $masuk): string
    {
        return mb_strimwidth('Beli '.angka($masuk->jumlah).' '.$masuk->bahan?->satuan.' '.$masuk->bahan?->nama_bahan, 0, 255);
    }
}