<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Dipasang setelah `auth`:
 * - akun yang dinonaktifkan admin saat sedang login → sesinya langsung diputus;
 * - akun baru / setelah reset password → wajib ganti password sebelum membuka halaman lain
 *   (termasuk sebelum bisa membuka modul lewat SSO).
 */
class EnsureAccountIsUsable
{
    /** Route yang tetap boleh dibuka saat wajib ganti password. */
    private const ALLOWED_WHILE_FORCED = ['account.password.edit', 'account.password.update', 'logout'];

    public function handle(Request $request, Closure $next): Response
    {
        /** @var User|null $user */
        $user = $request->user();

        if (! $user) {
            return $next($request);
        }

        if (! $user->isActive()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return to_route('login')->with('error', 'Akun Anda dinonaktifkan admin. Silakan hubungi admin YOS.');
        }

        if ($user->must_change_password && ! $request->routeIs(...self::ALLOWED_WHILE_FORCED)) {
            return to_route('account.password.edit');
        }

        return $next($request);
    }
}
