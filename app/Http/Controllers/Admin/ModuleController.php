<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Module;
use App\Services\ModuleDashboardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Pengaturan modul yang tergabung di YOS. Kunci rahasia tidak diatur di sini (ada di .env YOS),
 * halaman ini hanya menunjukkan apakah kuncinya sudah terisi.
 */
class ModuleController extends Controller
{
    public function index(): Response
    {
        $modules = Module::query()
            ->withCount('users')
            ->ordered()
            ->get()
            ->map(fn (Module $module): array => [
                'id' => $module->id,
                'code' => $module->code,
                'name' => $module->name,
                'description' => $module->description,
                'app_url' => $module->app_url,
                'sso_path' => $module->sso_path,
                'dashboard_path' => $module->dashboard_path,
                'icon' => $module->icon,
                'color' => $module->color,
                'sort_order' => $module->sort_order,
                'is_active' => $module->is_active,
                'users_count' => $module->users_count,
                'sso_env' => $module->ssoSecretEnvName(),
                'api_env' => $module->apiKeyEnvName(),
                'sso_configured' => $module->ssoSecret() !== null,
                'api_configured' => $module->apiKey() !== null,
                'example_launch_url' => $module->baseUrl().'/'.ltrim($module->sso_path, '/'),
                'dashboard_url' => $module->dashboardUrl(),
            ]);

        return Inertia::render('Admin/Modules/Index', [
            'modules' => $modules,
            'icons' => Module::ICONS,
            'colors' => Module::COLORS,
            'defaults' => [
                'sso_path' => config('yos.sso.default_path'),
                'dashboard_path' => config('yos.dashboard.default_path'),
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $this->normalize($request);
        $validated = $request->validate($this->rules(), $this->messages());

        $module = Module::query()->create($validated);

        return back()->with('success', sprintf(
            'Modul %s ditambahkan. Isi %s dan %s di .env YOS agar tombol Buka dan dashboard aktif.',
            $module->name,
            $module->ssoSecretEnvName(),
            $module->apiKeyEnvName(),
        ));
    }

    public function update(Request $request, Module $module, ModuleDashboardService $dashboards): RedirectResponse
    {
        $this->normalize($request);
        // Kode tidak bisa diganti: nama variabel .env & riwayat akses bergantung padanya.
        $validated = $request->validate($this->rules($module), $this->messages());
        unset($validated['code']);

        $module->update($validated);
        $dashboards->forget($module);

        return back()->with('success', sprintf('Modul %s berhasil diperbarui.', $module->name));
    }

    public function destroy(Module $module): RedirectResponse
    {
        $name = $module->name;
        $module->delete();

        return back()->with('success', sprintf('Modul %s dihapus dari YOS. Riwayat aksesnya tetap tersimpan.', $name));
    }

    /**
     * Tombol "Tes koneksi": panggil API ringkasan modul sekarang juga (tanpa cache).
     */
    public function test(Module $module, ModuleDashboardService $dashboards): RedirectResponse
    {
        $result = $dashboards->forModule($module, fresh: true);

        return match ($result['status']) {
            ModuleDashboardService::STATUS_OK => back()->with('success', sprintf(
                'Koneksi ke %s berhasil: %d angka ringkasan diterima.',
                $module->name,
                count($result['kpis']),
            )),
            default => back()->with('error', sprintf('Tes koneksi %s gagal: %s', $module->name, $result['message'])),
        };
    }

    private function normalize(Request $request): void
    {
        $request->merge([
            'code' => Module::normalizeCode($request->input('code')),
            'app_url' => rtrim(trim((string) $request->input('app_url')), '/'),
            'sso_path' => trim((string) $request->input('sso_path')) ?: config('yos.sso.default_path'),
            'dashboard_path' => filled($request->input('dashboard_path')) ? trim((string) $request->input('dashboard_path')) : null,
            'is_active' => $request->boolean('is_active'),
            'sort_order' => is_numeric($request->input('sort_order')) ? (int) $request->input('sort_order') : 0,
        ]);
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    private function rules(?Module $module = null): array
    {
        return [
            'code' => $module
                ? ['nullable']
                : ['required', 'string', 'max:30', 'regex:/^[A-Z][A-Z0-9_]*$/', Rule::unique('modules', 'code')],
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'app_url' => ['required', 'string', 'max:255', 'url:http,https'],
            'sso_path' => ['required', 'string', 'max:255', 'starts_with:/', 'regex:/\{tiket\}/'],
            'dashboard_path' => ['nullable', 'string', 'max:255', 'starts_with:/'],
            'icon' => ['required', Rule::in(Module::ICONS)],
            'color' => ['required', Rule::in(Module::COLORS)],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
            'is_active' => ['boolean'],
        ];
    }

    /** @return array<string, string> */
    private function messages(): array
    {
        return [
            'code.required' => 'Kode modul wajib diisi.',
            'code.regex' => 'Kode hanya huruf besar, angka, dan garis bawah, diawali huruf (mis. TOOLING).',
            'code.unique' => 'Kode ini sudah dipakai modul lain.',
            'name.required' => 'Nama modul wajib diisi.',
            'app_url.required' => 'Alamat web modul wajib diisi.',
            'app_url.url' => 'Alamat web harus diawali http:// atau https://',
            'sso_path.starts_with' => 'Path SSO harus diawali "/".',
            'sso_path.regex' => 'Path SSO harus memuat {tiket}, mis. /sso#tiket={tiket}',
            'dashboard_path.starts_with' => 'Path API ringkasan harus diawali "/".',
        ];
    }
}
