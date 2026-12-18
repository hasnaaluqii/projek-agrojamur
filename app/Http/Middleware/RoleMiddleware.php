<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pembatasan akses berdasarkan kolom users.divisi.
 *
 * Contoh pemakaian: ->middleware(['auth', 'role:farm,owner'])
 */
class RoleMiddleware
{
    public function handle(
        Request $request,
        Closure $next,
        string ...$roles
    ): Response {
        $user = $request->user();

        if (! $user) {
            abort(401, 'Silakan login terlebih dahulu.');
        }

        // Akun yang dinonaktifkan Owner saat masih login
        // langsung dikeluarkan.
        if (! $user->status_aktif) {
            Auth::guard('web')->logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson() || $request->is('api/*')) {
                abort(401, 'Akun Anda nonaktif. Hubungi Owner.');
            }

            return redirect()
                ->route('login')
                ->withErrors([
                    'username' => 'Akun Anda nonaktif. Hubungi Owner.'
                ]);
        }

        if (! in_array($user->divisi, $roles, true)) {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        return $next($request);
    }
}