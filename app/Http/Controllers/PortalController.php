<?php

namespace App\Http\Controllers;

use App\Models\Module;
use App\Models\User;
use App\Services\ModuleDashboardService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Beranda YOS: kartu modul (tombol "Buka" → SSO) + dashboard gabungan.
 *
 * Angka dashboard dimuat SETELAH halaman tampil (deferred prop), jadi modul yang lambat
 * tidak membuat beranda ikut lambat.
 */
class PortalController extends Controller
{
    /** Tombol "Perbarui" (abaikan cache) maksimal sekali per sekian detik per user. */
    private const REFRESH_COOLDOWN = 15;

    public function __invoke(Request $request, ModuleDashboardService $dashboards): Response
    {
        /** @var User $user */
        $user = $request->user();
        $modules = $user->accessibleModules();

        return Inertia::render('Portal', [
            'modules' => $modules->map(fn (Module $module): array => [
                'code' => $module->code,
                'name' => $module->name,
                'description' => $module->description,
                'icon' => $module->icon,
                'color' => $module->color,
                'app_url' => $module->baseUrl(),
                'open_url' => route('modules.open', $module),
                'sso_ready' => $module->isSsoReady(),
                'has_dashboard' => $module->hasDashboard(),
            ])->values(),
            'dashboards' => Inertia::defer(function () use ($request, $dashboards, $modules, $user): array {
                // Tombol "Perbarui" mengirim header ini (bukan query string, agar URL tetap bersih).
                $fresh = $request->header('X-YOS-Fresh') === '1'
                    && RateLimiter::attempt('dashboard-refresh:'.$user->id, 1, fn (): bool => true, self::REFRESH_COOLDOWN);

                return $dashboards->forModules($modules, $fresh);
            }),
        ]);
    }
}
