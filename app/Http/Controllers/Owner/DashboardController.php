<?php

namespace App\Http\Controllers\Owner;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use Illuminate\View\View;

/**
 * Dashboard Untung (Dashboard Pemilik) – Anggota 5. Hanya Owner.
 * Route: routes/owner.php, grup middleware ['auth', 'role:owner'] (nama route owner.dashboard).
 *
 * Membaca data CRUD semua anggota: kas masuk otomatis dari pesanan (Anggota 4),
 * kas keluar (Anggota 5), produksi (Anggota 2), stok bahan (Anggota 5).
 * Tombol Cetak Laporan memakai route laporan Anggota 4; Registrasi Karyawan memakai route Anggota 1.
 */
class DashboardController extends Controller
{
    public function __construct(private DashboardService $dashboard)
    {
    }

    public function index(): View
    {
        return view('owner.dashboard.index', $this->dashboard->ringkasan());
    }
}