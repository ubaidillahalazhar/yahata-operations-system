<?php

namespace App\Http\Middleware;

use App\Models\Module;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * Root template Inertia: resources/views/app.blade.php
     */
    protected $rootView = 'app';

    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Props yang tersedia di semua halaman React (usePage().props).
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'app' => [
                'name' => config('app.name'),
                'short_name' => config('app.short_name'),
                'company' => config('app.company'),
            ],
            'auth' => [
                'user' => $user ? [
                    'id' => $user->id,
                    'nik' => $user->nik,
                    'username' => $user->username,
                    'name' => $user->name,
                    'department' => $user->department,
                    'role' => $user->role,
                    'is_admin' => $user->isAdmin(),
                ] : null,
            ],
            // Menu PORTAL di sidebar: satu item per modul yang boleh dibuka user.
            'nav_modules' => fn (): array => $user
                ? $user->accessibleModules()->map(fn (Module $module): array => [
                    'code' => $module->code,
                    'name' => $module->name,
                    'icon' => $module->icon,
                    'color' => $module->color,
                    'ready' => $module->isSsoReady(),
                ])->values()->all()
                : [],
            'flash' => fn (): array => [
                'success' => $request->session()->get('success'),
                'error' => $request->session()->get('error'),
            ],
        ];
    }
}
