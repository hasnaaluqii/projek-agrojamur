<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\TransaksiKasResource;
use App\Models\TransaksiKas;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * REST API (GET) Transaksi Kas – Anggota 5.
 * Route: routes/api.php, middleware ['web', 'auth', 'role:office,owner'].
 *
 * GET /api/transaksi-kas ? jenis_arus=Keluar&kategori=Beli%20Bahan&tanggal=2026-12-10&page=1&per_page=15
 * GET /api/transaksi-kas/{id}
 *
 * Office hanya boleh melihat transaksi Keluar: jenis_arus=Masuk atau id kas masuk → 403.
 * Tamu → 401, role farm → 403, id tidak ada → 404, filter salah → 422.
 */
class TransaksiKasApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $semuaKategori = array_merge(array_keys(config('agro.kategori_pengeluaran')), array_keys(config('agro.kategori_pemasukan')));

        $filter = $request->validate([
            'jenis_arus' => ['nullable', 'in:Masuk,Keluar'],
            'kategori' => ['nullable', 'in:'.implode(',', $semuaKategori)],
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ], [
            'jenis_arus.in' => 'Parameter jenis_arus harus Masuk atau Keluar.',
            'kategori.in' => 'Parameter kategori tidak valid.',
            'tanggal.date_format' => 'Parameter tanggal harus berformat YYYY-MM-DD.',
            'per_page.integer' => 'Parameter per_page harus berupa angka.',
            'per_page.min' => 'Parameter per_page minimal 1.',
            'per_page.max' => 'Parameter per_page maksimal 100.',
        ]);

        $owner = $request->user()->isOwner();
        if (! $owner && ($filter['jenis_arus'] ?? null) === 'Masuk') {
            return $this->terlarang();
        }
        $jenis = $owner ? ($filter['jenis_arus'] ?? null) : 'Keluar';

        $data = TransaksiKas::with(['pengguna', 'pesanan', 'bahanMasuk.bahan'])
            ->when($jenis, fn ($q, $j) => $q->where('jenis_arus', $j))
            ->when($filter['kategori'] ?? null, fn ($q, $k) => $q->where('kategori', $k))
            ->when($filter['tanggal'] ?? null, fn ($q, $t) => $q->whereDate('waktu_transaksi', $t))
            ->orderByDesc('waktu_transaksi')->orderByDesc('id')
            ->paginate((int) ($filter['per_page'] ?? 15))
            ->withQueryString();

        return response()->json([
            'success' => true,
            'message' => 'Data transaksi kas berhasil diambil',
            'data' => TransaksiKasResource::collection($data->getCollection())->resolve($request),
            'meta' => [
                'current_page' => $data->currentPage(),
                'per_page' => $data->perPage(),
                'total' => $data->total(),
                'last_page' => $data->lastPage(),
            ],
        ]);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $kas = ctype_digit($id)
            ? TransaksiKas::with(['pengguna', 'pesanan', 'bahanMasuk.bahan'])->find((int) $id)
            : null;

        if (! $kas) {
            return response()->json(['success' => false, 'message' => 'Data tidak ditemukan'], 404);
        }

        if (! $request->user()->isOwner() && $kas->jenis_arus !== 'Keluar') {
            return $this->terlarang();
        }

        return response()->json([
            'success' => true,
            'message' => 'Detail transaksi kas berhasil diambil',
            'data' => (new TransaksiKasResource($kas))->resolve($request),
        ]);
    }

    private function terlarang(): JsonResponse
    {
        return response()->json([
            'success' => false,
            'message' => 'Bagian Office hanya dapat melihat transaksi uang keluar.',
        ], 403);
    }
}