<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProduksiResource;
use App\Models\ProduksiHarian;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * REST API (GET) Produksi Harian – Anggota 2.
 * Route: routes/api.php, middleware ['web', 'auth', 'role:farm,owner'].
 *
 * GET /api/produksi ?tanggal_dari=2026-12-01&tanggal_sampai=2026-12-09&page=1&per_page=15
 * GET /api/produksi/{id} (beserta rincian pemakaian bahan)
 *
 * Tamu → 401, role office → 403, id tidak ada → 404 (lihat bootstrap/app.php).
 */
class ProduksiApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filter = $request->validate([
            'tanggal_dari' => ['nullable', 'date_format:Y-m-d'],
            'tanggal_sampai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:tanggal_dari'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ], [
            'tanggal_dari.date_format' => 'Parameter tanggal_dari harus berformat YYYY-MM-DD.',
            'tanggal_sampai.date_format' => 'Parameter tanggal_sampai harus berformat YYYY-MM-DD.',
            'tanggal_sampai.after_or_equal' => 'Parameter tanggal_sampai tidak boleh sebelum tanggal_dari.',
            'per_page.integer' => 'Parameter per_page harus berupa angka.',
            'per_page.min' => 'Parameter per_page minimal 1.',
            'per_page.max' => 'Parameter per_page maksimal 100.',
        ]);

        $data = ProduksiHarian::with('pengguna')
            ->when($filter['tanggal_dari'] ?? null, fn ($q, $tgl) => $q->whereDate('tanggal', '>=', $tgl))
            ->when($filter['tanggal_sampai'] ?? null, fn ($q, $tgl) => $q->whereDate('tanggal', '<=', $tgl))
            ->orderByDesc('tanggal')->orderByDesc('id')
            ->paginate((int) ($filter['per_page'] ?? 15))
            ->withQueryString();

        return response()->json([
            'success' => true,
            'message' => 'Data produksi harian berhasil diambil',
            'data' => ProduksiResource::collection($data->getCollection())->resolve($request),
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
        $produksi = ctype_digit($id)
            ? ProduksiHarian::with(['pengguna', 'pemakaianBahan.bahan'])->find((int) $id)
            : null;

        if (! $produksi) {
            return response()->json([
                'success' => false,
                'message' => 'Data tidak ditemukan',
            ], 404);
        }
        return response()->json([
            'success' => true,
            'message' => 'Detail produksi harian berhasil diambil',
            'data' => (new ProduksiResource($produksi))->resolve($request),
        ]);
    }
}