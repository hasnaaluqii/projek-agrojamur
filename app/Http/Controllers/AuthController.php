<?php

namespace App\Http\Controllers;

use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthController extends Controller
{
    // Maksimal 5 percobaan login gagal per menit.
    private const MAKS_PERCOBAAN = 5;

    /**
     * Menampilkan halaman login.
     */
    public function showLogin(Request $request): View
    {
        $role = in_array(
            $request->query('role'),
            ['owner', 'farm', 'office'],
            true
        )
            ? $request->query('role')
            : old('role', 'owner');

        return view('auth.login', compact('role'));
    }

    /**
     * Memproses login pengguna.
     */
    public function login(LoginRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $kunci = $this->throttleKey($request);

        // Periksa apakah percobaan login sudah melebihi batas.
        if (
            RateLimiter::tooManyAttempts(
                $kunci,
                self::MAKS_PERCOBAAN
            )
        ) {
            $detik = RateLimiter::availableIn($kunci);

            throw ValidationException::withMessages([
                'username' =>
                    "Terlalu banyak percobaan masuk. Coba lagi dalam {$detik} detik.",
            ]);
        }

        // Cari pengguna berdasarkan username.
        $user = User::where(
            'username',
            $data['username']
        )->first();

        // 1. Username atau kata sandi salah.
        if (
            ! $user ||
            ! Hash::check(
                $data['password'],
                $user->password
            )
        ) {
            $this->gagal(
                $kunci,
                'Nama pengguna atau kata sandi salah.'
            );
        }

        // 2. Role yang dipilih tidak sesuai.
        if ($user->divisi !== $data['role']) {
            $this->gagal(
                $kunci,
                'Nama pengguna tidak terdaftar pada peran yang dipilih.'
            );
        }

        // 3. Akun nonaktif.
        if (! $user->status_aktif) {
            $this->gagal(
                $kunci,
                'Akun Anda nonaktif. Hubungi Owner untuk mengaktifkan kembali.'
            );
        }

        // 4. Proses autentikasi Laravel.
        $berhasil = Auth::attempt([
            'username' => $data['username'],
            'password' => $data['password'],
            'divisi' => $data['role'],
            'status_aktif' => true,
        ], $data['remember'] ?? false);

        if (! $berhasil) {
            $this->gagal(
                $kunci,
                'Nama pengguna atau kata sandi salah.'
            );
        }

        // 5. Login berhasil.
        RateLimiter::clear($kunci);

        // Membuat ulang session untuk keamanan.
        $request->session()->regenerate();

        // Arahkan pengguna ke halaman sesuai divisi.
        return redirect()
            ->intended(route($user->homeRoute()))
            ->with(
                'success',
                'Selamat datang, '.$user->namaDepan().'!'
            );
    }

    /**
     * Logout pengguna.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        // Hapus session lama.
        $request->session()->invalidate();

        // Buat token CSRF baru.
        $request->session()->regenerateToken();

        return redirect()
            ->route('login')
            ->with(
                'success',
                'Anda telah keluar dari sistem.'
            );
    }

    /**
     * Halaman lupa kata sandi.
     *
     * Sistem tidak memakai reset melalui email.
     * Pengguna diarahkan menghubungi Owner via WhatsApp.
     */
    public function lupaSandi(Request $request): View
    {
        $username = Str::limit(
            trim(
                (string) $request->query('username', '')
            ),
            50,
            ''
        );

        return view('auth.lupa-sandi', [
            'username' => $username,

            'waOwner' => preg_replace(
                '/\D/',
                '',
                (string) config('agro.wa_owner')
            ),
        ]);
    }

    /**
     * Mencatat percobaan login gagal.
     */
    private function gagal(
        string $kunci,
        string $pesan
    ): never {
        RateLimiter::hit($kunci, 60);

        throw ValidationException::withMessages([
            'username' => $pesan
        ]);
    }

    /**
     * Membuat kunci pembatasan login.
     *
     * Berdasarkan username dan alamat IP.
     */
    private function throttleKey(Request $request): string
    {
        return 'login|'
            .Str::transliterate(
                Str::lower(
                    (string) $request->input('username')
                )
            )
            .'|'
            .$request->ip();
    }
}