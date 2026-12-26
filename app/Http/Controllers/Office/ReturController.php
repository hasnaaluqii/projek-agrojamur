<?php

namespace App\Http\Controllers\Office;

use App\Http\Controllers\Controller;
use App\Http\Requests\Office\StoreReturRequest;
use App\Models\Pesanan;
use App\Models\Retur;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * Retur Baglog (Ganti Baglog Rusak) dan Retur Jamur – fitur pendukung Anggota 2.
 * Route: routes/office.php, grup middleware ['auth', 'role:office,owner'].
 *
 * index GET /office/retur → form Retur Baglog, form Retur Jamur, daftar retur
 * store POST /office/retur
 * selesai PATCH /office/retur/{retur}/selesai → ubah status Diproses → Selesai
 * destroy DELETE /office/retur/{retur} → hapus (dibutuhkan sebelum pesanan dihapus Anggota 4)
 *
 * Halaman Pesanan & Retur (Anggota 4) dapat menautkan tab "Retur Baglog" ke route office.retur.index,
 * dan tombol "Retur Jamur" pada detail pesanan ke office.retur.index?pesanan={id}.
 */
class ReturController extends Controller
{
    public function index(Request $request): View
    {
        $filter = $request->validate([
            'jenis' => ['nullable', 'in:Baglog,Jamur'],
            'status' => ['nullable', 'in:Diproses,Selesai'],
            'pesanan' => ['nullable', 'integer', 'min:1'],
        ], [
            'jenis.in' => 'Filter jenis retur tidak valid.',
            'status.in' => 'Filter status retur tidak valid.',
        ]);

        $data = Retur::with(['pengguna', 'pesanan'])
            ->when($filter['jenis'] ?? null, fn ($q, $v) => $q->where('jenis_retur', $v))
            ->when($filter['status'] ?? null, fn ($q, $v) => $q->where('status', $v))
            ->orderByDesc('tanggal_retur')->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        // Pilihan pesanan untuk retur jamur: 30 hari terakhir + pesanan yang dipilih lewat ?pesanan=
        $pesananDipilih = isset($filter['pesanan']) ? Pesanan::find($filter['pesanan']) : null;
        $daftarPesanan = Pesanan::where('tanggal_pesan', '>=', now()->subDays(30)->startOfDay())
            ->orderByDesc('tanggal_pesan')->orderByDesc('id')
            ->limit(100)
            ->get();
        if ($pesananDipilih && ! $daftarPesanan->contains('id', $pesananDipilih->id)) {
            $daftarPesanan->prepend($pesananDipilih);
        }

        // Sisa kg tiap pesanan yang masih bisa diretur (hanya untuk tampilan; dicek ulang saat simpan)
        $sudahRetur = Retur::where('jenis_retur', 'Jamur')
            ->whereIn('id_pesanan', $daftarPesanan->pluck('id'))
            ->groupBy('id_pesanan')
            ->selectRaw('id_pesanan, SUM(jumlah) AS total')
            ->pluck('total', 'id_pesanan');
        $sisaPesanan = $daftarPesanan->mapWithKeys(fn (Pesanan $p) => [
            $p->id => max(0, round((float) $p->jumlah_kg - (float) ($sudahRetur[$p->id] ?? 0), 2)),
        ]);

        return view('office.retur.index', [
            'data' => $data,
            'filter' => $filter,
            'daftarPesanan' => $daftarPesanan,
            'sisaPesanan' => $sisaPesanan,
            'pesananDipilih' => $pesananDipilih,
            'tabAwal' => old('jenis_retur', $pesananDipilih ? 'Jamur' : 'Baglog'),
            'hariIni' => [
                'jumlah' => Retur::whereDate('tanggal_retur', today())->count(),
                'diproses' => Retur::where('status', 'Diproses')->count(),
            ],
        ]);
    }

    public function store(StoreReturRequest $request): RedirectResponse
    {
        $data = $request->validated();

        if ($data['jenis_retur'] === 'Baglog') {
            Retur::create([
                'id_pengguna' => $request->user()->id,
                'id_pesanan' => null,
                'tanggal_retur' => now(),
                'nama_pelanggan' => $data['nama_pelanggan'],
                'jenis_retur' => 'Baglog',
                'jumlah' => (int) $data['jumlah'],
                'status' => 'Diproses',
            ]);

            return redirect()->route('office.retur.index')
                ->with('success', 'Retur '.angka($data['jumlah']).' baglog untuk '.$data['nama_pelanggan'].' sedang diproses.');
        }

        // Retur Jamur: jumlah tidak boleh melebihi sisa kg pesanan yang belum diretur.
        // Pesanan dikunci agar dua retur bersamaan tidak melewati batas.
        $retur = DB::transaction(function () use ($data, $request) {
            $pesanan = Pesanan::whereKey($data['id_pesanan'])->lockForUpdate()->firstOrFail();
            $sudahRetur = (float) Retur::where('id_pesanan', $pesanan->id)
                ->where('jenis_retur', 'Jamur')
                ->sum('jumlah');
            $sisa = round((float) $pesanan->jumlah_kg - $sudahRetur, 2);

            if ((float) $data['jumlah'] > $sisa) {
                throw ValidationException::withMessages([
                    'jumlah' => $sisa > 0
                        ? 'Jumlah retur melebihi sisa pesanan. Maksimal '.angka($sisa).' Kg.'
                        : 'Seluruh jamur pada pesanan ini sudah diretur.',
                ]);
            }

            return Retur::create([
                'id_pengguna' => $request->user()->id,
                'id_pesanan' => $pesanan->id,
                'tanggal_retur' => now(),
                'nama_pelanggan' => $pesanan->nama_pembeli, // dari pesanan, bukan dari browser
                'jenis_retur' => 'Jamur',
                'jumlah' => $data['jumlah'],
                'status' => 'Diproses',
            ]);
        });

        return redirect()->route('office.retur.index')
            ->with('success', 'Retur jamur '.angka($retur->jumlah).' Kg dari '.$retur->nama_pelanggan.' sedang diproses.');
    }

    /** Ubah status Diproses → Selesai. */
    public function selesai(Retur $retur): RedirectResponse
    {
        $berubah = DB::transaction(function () use ($retur) {
            $r = Retur::whereKey($retur->id)->lockForUpdate()->first();

            if ($r->status === 'Selesai') {
                return false;
            }

            $r->update(['status' => 'Selesai']);

            return true;
        });
        return back(fallback: route('office.retur.index'))->with(
            $berubah ? 'success' : 'warning',
            $berubah ? 'Retur '.$retur->nama_pelanggan.' ditandai selesai.' : 'Retur ini sudah selesai sebelumnya.'
        );
    }

    public function destroy(Retur $retur): RedirectResponse
    {
        $nama = $retur->nama_pelanggan;
        $retur->delete();

        return back(fallback: route('office.retur.index'))
            ->with('success', 'Data retur '.$nama.' berhasil dihapus.');
    }
}