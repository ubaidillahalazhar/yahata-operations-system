<?php

namespace App\Http\Controllers;

use App\Models\Module;
use App\Models\User;
use App\Services\ModuleDashboardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * GET /m/{KODE} → halaman modul di dalam YOS.
 * - SSO siap   : dashboard ASLI modul tampil di iframe (masuk otomatis lewat /open/{KODE}?embed=1).
 * - Belum siap : kartu status berisi apa yang masih harus diisi admin.
 */
class ModuleViewController extends Controller
{
    public function __invoke(Request $request, Module $module, ModuleDashboardService $dashboards): RedirectResponse|Response
    {
        /** @var User $user */
        $user = $request->user();

        if (! $user->canOpen($module)) {
            return to_route('home')->with('error', sprintf('Anda belum diberi akses ke modul %s. Hubungi admin YOS.', $module->name));
        }

        $ready = $module->isSsoReady();

        return Inertia::render('Modules/Show', [
            'module' => [
                'code' => $module->code,
                'name' => $module->name,
                'description' => $module->description,
                'icon' => $module->icon,
                'color' => $module->color,
                'app_url' => $module->baseUrl(),
                'open_url' => route('modules.open', $module),
                'sso_ready' => $ready,
                'sso_env' => $module->ssoSecretEnvName(),
            ],
            'frame_url' => $ready ? route('modules.open', [$module, 'embed' => 1]) : null,
            // Hanya untuk modul yang belum siap: status "jendela" API (sama seperti kartu beranda lama).
            'dashboard' => $ready ? null : Inertia::defer(fn (): array => $dashboards->forModule($module)),
        ]);
    }
}
