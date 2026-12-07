<?php

namespace Database\Seeders;

use App\Models\Module;
use Illuminate\Database\Seeder;

class ModuleSeeder extends Seeder
{
    /**
     * Tiga sistem awal YOS. Alamat di bawah untuk laptop development; ubah lewat menu Admin → Modul.
     * Path SSO & API mengikuti panduan Superapps YFI (sama dengan Control Stock Tooling).
     */
    public function run(): void
    {
        $modules = [
            [
                'code' => 'MACHINE',
                'name' => 'Machine Activity',
                'description' => 'Informasi inventaris & aktivitas mesin area produksi',
                'app_url' => 'http://localhost:8001',
                'icon' => 'Factory',
                'color' => 'violet',
                'sort_order' => 10,
            ],
            [
                'code' => 'TOOLING',
                'name' => 'Tooling Management',
                'description' => 'Control stock tooling, life time, dan laporan kerusakan',
                'app_url' => 'http://localhost:8000',
                'icon' => 'Wrench',
                'color' => 'blue',
                'sort_order' => 20,
            ],
            [
                'code' => 'SAFETY',
                'name' => 'Safety Patrol',
                'description' => 'Temuan & tindak lanjut patroli keselamatan kerja',
                'app_url' => 'http://localhost:8002',
                'icon' => 'ShieldCheck',
                'color' => 'emerald',
                'sort_order' => 30,
            ],
        ];

        foreach ($modules as $module) {
            Module::query()->firstOrCreate(['code' => $module['code']], [
                ...$module,
                'sso_path' => config('yos.sso.default_path'),
                'dashboard_path' => config('yos.dashboard.default_path'),
                'is_active' => true,
            ]);
        }
    }
}
