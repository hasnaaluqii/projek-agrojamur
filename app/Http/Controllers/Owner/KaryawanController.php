<?php

namespace App\Http\Controllers\Owner;

use App\Http\Requests\StoreKaryawanRequest;
use App\Http\Requests\UpdateKaryawanRequest;
use Illuminate\Http\RedirectResponse;
use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Hash;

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
    /**
 * Form tambah karyawan.
 */
public function create(): View
{
    return view('owner.karyawan.create');
}

/**
 * Simpan karyawan baru.
 */
public function store(StoreKaryawanRequest $request): RedirectResponse
{
    $data = $request->validated();

    $data['didaftarkan_oleh'] = auth()->id();
    $data['status_aktif'] = true;

    User::create($data);

    return redirect()
        ->route('owner.karyawan.index')
        ->with('success', 'Karyawan berhasil ditambahkan.');
}

/**
 * Form edit karyawan.
 */
public function edit(User $karyawan): View
{
    abort_if($karyawan->divisi === 'owner', 403);

    return view('owner.karyawan.edit', compact('karyawan'));
}

/**
 * Simpan perubahan karyawan.
 */
public function update(
    UpdateKaryawanRequest $request,
    User $karyawan
): RedirectResponse {
    abort_if($karyawan->divisi === 'owner', 403);

    $karyawan->update($request->validated());

    return redirect()
        ->route('owner.karyawan.index')
        ->with('success', 'Data karyawan berhasil diperbarui.');
}

/**
 * Mengaktifkan atau menonaktifkan akun karyawan.
 */
public function toggleStatus(User $karyawan): RedirectResponse
{
    // Owner tidak boleh diubah melalui fitur karyawan.
    abort_unless(
        in_array($karyawan->divisi, ['farm', 'office'], true),
        403
    );

    $karyawan->update([
        'status_aktif' => ! $karyawan->status_aktif,
    ]);

    $pesan = $karyawan->status_aktif
        ? 'Akun karyawan berhasil diaktifkan.'
        : 'Akun karyawan berhasil dinonaktifkan.';

    return redirect()
        ->route('owner.karyawan.index')
        ->with('success', $pesan);
}

/**
 * Reset password karyawan.
 */
public function resetPassword(User $karyawan): RedirectResponse
{
    // Owner tidak boleh direset melalui fitur karyawan.
    abort_unless(
        in_array($karyawan->divisi, ['farm', 'office'], true),
        403
    );

    // Password sementara dibuat secara acak.
    $passwordBaru = Str::random(12);

    $karyawan->update([
        'password' => Hash::make($passwordBaru),
    ]);

    // Password hanya ditampilkan satu kali.
    return redirect()
        ->route('owner.karyawan.index')
        ->with('success', 'Password berhasil direset.')
        ->with('password_baru', $passwordBaru)
        ->with('nama_karyawan', $karyawan->nama_lengkap);
}

}