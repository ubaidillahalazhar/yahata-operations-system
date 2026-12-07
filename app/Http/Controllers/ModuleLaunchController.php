<?php

namespace App\Http\Controllers;

use App\Enums\AccessEvent;
use App\Models\AccessLog;
use App\Models\Module;
use App\Models\User;
use App\Support\SsoTicket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * "Pintu": GET /open/{KODE} → buat tiket SSO untuk NIK user → arahkan browser ke
 * <app_url modul>/sso#tiket=<tiket>. Modul memeriksa tiket lalu login dengan akun lokal ber-NIK sama.
 *
 * GET /open/{KODE}?embed=1 dipakai iframe di halaman modul YOS → modul tampil tanpa sidebar sendiri.
 *
 * Tiket ada di bagian #hash sehingga tidak tercatat di log server mana pun.
 */
class ModuleLaunchController extends Controller
{
    public function __invoke(Request $request, Module $module): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $embed = $request->boolean('embed');

        if (! $user->canOpen($module)) {
            AccessLog::record(AccessEvent::OpenModuleDenied, $request, $user, $module, note: 'Tidak punya akses / modul nonaktif');

            return $this->fail($embed, sprintf('Anda belum diberi akses ke modul %s. Hubungi admin YOS.', $module->name));
        }

        $secret = $module->ssoSecret();

        if ($secret === null) {
            AccessLog::record(AccessEvent::OpenModuleDenied, $request, $user, $module, note: $module->ssoSecretEnvName().' belum diisi');

            return $this->fail($embed, sprintf(
                'Masuk otomatis ke %s belum diaktifkan (%s belum diisi di .env YOS). Hubungi admin.',
                $module->name,
                $module->ssoSecretEnvName(),
            ));
        }

        $tiket = SsoTicket::make($user->nik, $secret);

        AccessLog::record(AccessEvent::OpenModule, $request, $user, $module);

        return redirect()->away($module->launchUrl($tiket, $embed));
    }

    /** Di dalam iframe jangan arahkan ke halaman YOS (YOS akan tampil di dalam YOS). */
    private function fail(bool $embed, string $message): RedirectResponse
    {
        abort_if($embed, 403, $message);

        return to_route('home')->with('error', $message);
    }
}
