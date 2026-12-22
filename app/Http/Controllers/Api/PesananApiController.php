<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PesananResource;
use App\Models\Pesanan;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PesananApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filter = $request->validate([
            'status_bayar' => ['nullable', 'in:Lunas,Belum'],
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
            'q' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ], [
            'status_bayar.in' => 'Parameter status_bayar harus Lunas atau Belum.',
            'tanggal.date_format' => 'Parameter tanggal harus berformat YYYY-MM-DD.',
            'q.max' => 'Parameter q maksimal 100 karakter.',
            'per_page.integer' => 'Parameter per_page harus berupa angka.',
            'per_page.min' => 'Parameter per_page minimal 1.',
            'per_page.max' => 'Parameter per_page maksimal 100.',
        ]);

        $data = Pesanan::with(['pengguna', 'transaksiKas'])
            ->when($filter['status_bayar'] ?? null, fn ($q, $s) => $q->where('status_bayar', $s))
            ->when($filter['tanggal'] ?? null, fn ($q, $tgl) => $q->whereDate('tanggal_pesan', $tgl))
            ->when(trim($filter['q'] ?? '') !== '', fn ($q) => $q->where('nama_pembeli', 'like', '%'.addcslashes(trim($filter['q']), '%_\\').'%'))
            ->orderByDesc('tanggal_pesan')->orderByDesc('id')
            ->paginate((int) ($filter['per_page'] ?? 15))
            ->withQueryString();

        return response()->json([
            'success' => true,
            'message' => 'Data pesanan berhasil diambil',
            'data' => PesananResource::collection($data->getCollection())->resolve($request),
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
        $pesanan = ctype_digit($id)
            ? Pesanan::with(['pengguna', 'transaksiKas', 'retur'])->find((int) $id)
            : null;

        if (! $pesanan) {
            return response()->json([
                'success' => false,
                'message' => 'Data tidak ditemukan',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Detail pesanan berhasil diambil',
            'data' => (new PesananResource($pesanan))->resolve($request),
        ]);
    }
}