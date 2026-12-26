<?php

namespace App\Http\Controllers\Office;

use App\Http\Controllers\Controller;
use App\Http\Requests\Office\StoreTransaksiKasRequest;
use App\Http\Requests\Office\UpdateTransaksiKasRequest;
use App\Models\TransaksiKas;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * CRUD Transaksi Kas (Uang Keluar) – Anggota 5. Layar "Pencatatan Uang Keluar".
 * Route: routes/office.php, grup middleware ['auth', 'role:office,owner'].
 *
 * create GET /office/kas → form Catat Uang Keluar + Riwayat Hari Ini (nama: office.kas)
 * index GET /office/kas/riwayat → Riwayat Kas (filter tanggal, jenis arus, kategori, total)
 * store POST /office/kas
 * edit GET /office/kas/{kas}/edit
 * update PUT /office/kas/{kas}
 * destroy DELETE /office/kas/{kas}
 *
 * Aturan:
 * - Office hanya melihat dan mengelola transaksi Keluar; Owner melihat Masuk dan Keluar.
 * - Kas Masuk otomatis dari pesanan (id_pesanan terisi) read-only: mengikuti data pesanan (KasService, Anggota 4).
 * - Kas Keluar dari bahan masuk (id_bahan_masuk terisi) dikelola lewat Stok Gudang agar stok & kas tetap sejalan.
 */
class TransaksiKasController extends Controller
{
    /** Layar Catat Uang Keluar: form + riwayat pengeluaran hari ini. */
    public function create(): View
    {
        $hariIni = TransaksiKas::with(['pengguna', 'pesanan', 'bahanMasuk.bahan'])
            ->where('jenis_arus', 'Keluar')
            ->whereDate('waktu_transaksi', today())
            ->orderByDesc('waktu_transaksi')->orderByDesc('id')
            ->get();

        return view('office.kas.create', [
            'hariIni' => $hariIni,
            'totalHariIni'=> (float) $hariIni->sum('nominal'),
            'kategori' => config('agro.kategori_pengeluaran'),
        ]);
    }

    /** Riwayat Kas dengan filter tanggal, jenis arus, kategori, dan total. */
    public function index(Request $request): View
    {
        $owner = $request->user()->isOwner();
        $semuaKategori = array_merge(array_keys(config('agro.kategori_pengeluaran')), array_keys(config('agro.kategori_pemasukan')));

        $filter = $request->validate([
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'jenis_arus' => ['nullable', $owner ? 'in:Masuk,Keluar' : 'in:Keluar'],
            'kategori' => ['nullable', 'in:'.implode(',', $semuaKategori)],
        ], [
            'tanggal.date_format' => 'Format tanggal harus TTTT-BB-HH.',
            'jenis_arus.in' => $owner ? 'Filter jenis arus tidak valid.' : 'Bagian Office hanya dapat melihat uang keluar.',
            'kategori.in' => 'Filter kategori tidak valid.',
        ]);

        // Office selalu dibatasi ke transaksi Keluar
        $jenis = $owner ? ($filter['jenis_arus'] ?? null) : 'Keluar';

        $query = TransaksiKas::query()
            ->when($jenis, fn ($q, $j) => $q->where('jenis_arus', $j))
            ->when($filter['tanggal'] ?? null, fn ($q, $t) => $q->whereDate('waktu_transaksi', $t))
            ->when($filter['kategori'] ?? null, fn ($q, $k) => $q->where('kategori', $k));

        $total = (clone $query)->selectRaw(
            "COUNT(*) AS jumlah,
             COALESCE(SUM(CASE WHEN jenis_arus = 'Masuk' THEN nominal ELSE 0 END), 0) AS masuk,
             COALESCE(SUM(CASE WHEN jenis_arus = 'Keluar' THEN nominal ELSE 0 END), 0) AS keluar"
        )->first();

        $data = $query->with(['pengguna', 'pesanan', 'bahanMasuk.bahan'])
            ->orderByDesc('waktu_transaksi')->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('office.kas.index', [
            'data' => $data,
            'filter' => $filter,
            'owner' => $owner,
            'kategori' => $owner ? $semuaKategori : array_keys(config('agro.kategori_pengeluaran')),
            'total' => [
                'jumlah' => (int) $total->jumlah,
                'masuk' => (float) $total->masuk,
                'keluar' => (float) $total->keluar,
                'bersih' => (float) $total->masuk - (float) $total->keluar,
            ],
        ]);
    }

    public function store(StoreTransaksiKasRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $kas = TransaksiKas::create([
            'id_pengguna' => $request->user()->id,
            'id_pesanan' => null,
            'id_bahan_masuk' => null,
            'waktu_transaksi' => Carbon::createFromFormat('Y-m-d\TH:i', $data['waktu_transaksi']),
            'jenis_arus' => 'Keluar', // dari server, bukan browser
            'kategori' => $data['kategori'],
            'nominal' => $data['nominal'],
            'keterangan' => $data['keterangan'] ?? null,
        ]);

        return redirect()->route('office.kas')
            ->with('success', 'Pengeluaran '.rupiah($kas->nominal).' ('.$kas->kategori.') tersimpan.');
    }

    public function edit(Request $request, TransaksiKas $kas): View|RedirectResponse
    {
        if ($tolak = $this->tolakJikaTidakBisaDiubah($request, $kas)) {
            return $tolak;
        }

        return view('office.kas.edit', [
            'kas' => $kas->load('pengguna'),
            'kategori' => $kas->jenis_arus === 'Masuk' ? config('agro.kategori_pemasukan') : config('agro.kategori_pengeluaran'),
        ]);
    }

    public function update(UpdateTransaksiKasRequest $request, TransaksiKas $kas): RedirectResponse
    {
        if ($tolak = $this->tolakJikaTidakBisaDiubah($request, $kas)) {
            return $tolak;
        }

        $data = $request->validated();

        DB::transaction(function () use ($kas, $data) {
            $terkunci = TransaksiKas::whereKey($kas->id)->lockForUpdate()->firstOrFail();
            $terkunci->update([
                'waktu_transaksi' => Carbon::createFromFormat('Y-m-d\TH:i', $data['waktu_transaksi']),
                'kategori' => $data['kategori'],
                'nominal' => $data['nominal'],
                'keterangan' => $data['keterangan'] ?? null,
            ]);
        });
        return redirect()->route('office.kas.index', $this->filterKembali($request))
            ->with('success', 'Transaksi '.$data['kategori'].' '.rupiah($data['nominal']).' berhasil diperbarui.');
    }

    public function destroy(Request $request, TransaksiKas $kas): RedirectResponse
    {
        if ($tolak = $this->tolakJikaTidakBisaDiubah($request, $kas)) {
            return $tolak;
        }

        $teks = $kas->kategori.' '.rupiah($kas->nominal);
        DB::transaction(fn () => TransaksiKas::whereKey($kas->id)->lockForUpdate()->firstOrFail()->delete());

        return back(fallback: route('office.kas.index'))
            ->with('success', 'Transaksi '.$teks.' berhasil dihapus.');
    }

    /**
     * Office tidak boleh menyentuh kas Masuk (403). Kas otomatis (dari pesanan atau bahan masuk)
     * hanya bisa dilihat; pengguna diarahkan ke modul sumbernya.
     */
    private function tolakJikaTidakBisaDiubah(Request $request, TransaksiKas $kas): ?RedirectResponse
    {
        abort_if(! $request->user()->isOwner() && $kas->jenis_arus !== 'Keluar', 403, 'Bagian Office hanya dapat mengelola uang keluar.');

        if ($kas->isOtomatisDariPesanan()) {
            return back(fallback: route('office.kas.index'))
                ->with('error', 'Kas masuk dari pesanan dicatat otomatis dan hanya bisa dilihat. Ubah lewat halaman pesanan.');
        }

        if ($kas->id_bahan_masuk !== null) {
            return back(fallback: route('office.kas.index'))
                ->with('error', 'Pengeluaran ini terhubung ke catatan bahan masuk. Ubah atau hapus lewat Stok Gudang.');
        }

        return null;
    }
    private function filterKembali(Request $request): array
    {
        return array_filter([
            'tanggal' => $request->input('kembali_tanggal'),
            'jenis_arus' => $request->input('kembali_jenis'),
            'kategori' => $request->input('kembali_kategori'),
            'page' => $request->input('kembali_page'),
        ]);
    }
}