<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KaryawanController extends Controller
{
    /**
     * Menampilkan daftar karyawan.
     */
    public function index(Request $request): View
    {
        $query = User::query()
            ->whereIn('divisi', ['farm', 'office']);

        // Pencarian nama atau username.
        if ($request->filled('cari')) {
            $cari = trim((string) $request->input('cari'));

            $query->where(function ($q) use ($cari) {
                $q->where('nama_lengkap', 'like', "%{$cari}%")
                    ->orWhere('username', 'like', "%{$cari}%");
            });
        }

        // Filter divisi.
        if (in_array($request->input('divisi'), ['farm', 'office'], true)) {
            $query->where('divisi', $request->input('divisi'));
        }

        // Filter status.
        if ($request->input('status') === 'aktif') {
            $query->where('status_aktif', true);
        } elseif ($request->input('status') === 'nonaktif') {
            $query->where('status_aktif', false);
        }

        $karyawan = $query
            ->orderBy('nama_lengkap')
            ->paginate(10)
            ->withQueryString();

        $totalKaryawan = User::whereIn('divisi', ['farm', 'office'])
            ->count();

        $totalAktif = User::whereIn('divisi', ['farm', 'office'])
            ->where('status_aktif', true)
            ->count();

        $totalNonaktif = User::whereIn('divisi', ['farm', 'office'])
            ->where('status_aktif', false)
            ->count();

        return view('owner.karyawan.index', compact(
            'karyawan',
            'totalKaryawan',
            'totalAktif',
            'totalNonaktif'
        ));
    }
}