<?php

namespace App\Http\Controllers\Api;

use App\Http\Resources\KaryawanResource;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class KaryawanApiController extends Controller
{
    /**
     * GET /api/karyawan
     *
     * Daftar karyawan Farm dan Office.
     */
    public function index(Request $request): JsonResponse
    {
        $query = User::query()
            ->whereIn('divisi', ['farm', 'office']);

        if ($request->filled('cari')) {
            $cari = trim((string) $request->input('cari'));

            $query->where(function ($q) use ($cari) {
                $q->where('nama_lengkap', 'like', "%{$cari}%")
                    ->orWhere('username', 'like', "%{$cari}%");
            });
        }

        if (in_array($request->query('divisi'), ['farm', 'office'], true)) {
            $query->where('divisi', $request->query('divisi'));
        }

        if ($request->query('status') === 'aktif') {
            $query->where('status_aktif', true);
        } elseif ($request->query('status') === 'nonaktif') {
            $query->where('status_aktif', false);
        }

        $karyawan = $query
            ->orderBy('nama_lengkap')
            ->paginate(10);

        return response()->json([
            'success' => true,
            'message' => 'Daftar karyawan berhasil diambil.',
            'data' => KaryawanResource::collection($karyawan->items()),
            'meta' => [
                'current_page' => $karyawan->currentPage(),
                'last_page' => $karyawan->lastPage(),
                'per_page' => $karyawan->perPage(),
                'total' => $karyawan->total(),
            ],
        ]);
    }

    /**
     * GET /api/karyawan/{karyawan}
     *
     * Detail karyawan.
     */
    public function show(User $karyawan): JsonResponse
    {
        abort_unless(
            in_array($karyawan->divisi, ['farm', 'office'], true),
            404
        );

        return response()->json([
            'success' => true,
            'message' => 'Detail karyawan berhasil diambil.',
            'data' => new KaryawanResource($karyawan),
        ]);
    }
}