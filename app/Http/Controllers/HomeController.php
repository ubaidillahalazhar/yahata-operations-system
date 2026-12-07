<?php

namespace App\Http\Controllers;

use App\Models\Module;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * GET / → langsung buka modul pertama (urutan menu PORTAL), utamakan yang SSO-nya sudah aktif.
 * Beranda kartu angka lama disembunyikan (masih ada di /beranda, tidak tampil di menu).
 */
class HomeController extends Controller
{
    public function __invoke(Request $request): RedirectResponse|Response
    {
        /** @var User $user */
        $user = $request->user();
        $modules = $user->accessibleModules();
        $target = $modules->first(fn (Module $module): bool => $module->isSsoReady()) ?? $modules->first();

        if ($target === null) {
            // Belum punya modul sama sekali → halaman Portal menampilkan pesan "minta akses ke admin".
            return Inertia::render('Portal', ['modules' => []]);
        }

        // Pesan (mis. "akses ditolak") dari halaman sebelumnya tetap tampil setelah dialihkan lagi.
        $request->session()->reflash();

        return to_route('modules.show', $target);
    }
}
