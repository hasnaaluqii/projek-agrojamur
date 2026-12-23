<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\PengecekanResource;
use App\Models\PengecekanKumbung;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PengecekanApiController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $filter = $request->validate([
            'id_kumbung' => ['nullable', 'integer', 'min:1'],
            'tanggal'    => ['nullable', 'date_format:Y-m-d'],
            'per_page'   => ['nullable', 'integer', 'min:1', 'max:100'],
        ], [
            'id_kumbung.integer'  => 'Parameter id_kumbung harus berupa angka.',
            'tanggal.date_format' => 'Parameter tanggal harus berformat YYYY-MM-DD.',
            'per_page.max'        => 'Parameter per_page maksimal 100.',
        ]);

        $data = PengecekanKumbung::with(['kumbung', 'pengguna'])
            ->when($filter['id_kumbung'] ?? null, fn ($q, $id) => $q->where('id_kumbung', $id))
            ->when($filter['tanggal'] ?? null, fn ($q, $tgl) => $q->whereDate('waktu_cek', $tgl))
            ->orderByDesc('waktu_cek')->orderByDesc('id')
            ->paginate((int) ($filter['per_page'] ?? 15))
            ->withQueryString();

        return response()->json([
            'success' => true,
            'message' => 'Data pengecekan kumbung berhasil diambil',
            'data'    => PengecekanResource::collection($data->getCollection())->resolve($request),
            'meta'    => [
                'current_page' => $data->currentPage(),
                'per_page'     => $data->perPage(),
                'total'        => $data->total(),
                'last_page'    => $data->lastPage(),
            ],
        ]);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $cek = ctype_digit($id)
            ? PengecekanKumbung::with(['kumbung', 'pengguna'])->find((int) $id)
            : null;

        if (! $cek) {
            return response()->json([
                'success' => false,
                'message' => 'Data tidak ditemukan',
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Detail pengecekan kumbung berhasil diambil',
            'data'    => (new PengecekanResource($cek))->resolve($request),
        ]);
    }
}