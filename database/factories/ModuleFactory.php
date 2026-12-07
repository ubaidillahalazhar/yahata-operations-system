<?php

namespace Database\Factories;

use App\Models\Module;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Module>
 */
class ModuleFactory extends Factory
{
    protected $model = Module::class;

    public function definition(): array
    {
        return [
            'code' => 'TOOLING',
            'name' => 'Tooling Management',
            'description' => 'Control stock tooling',
            'app_url' => 'http://tooling.test',
            'sso_path' => '/sso#tiket={tiket}',
            'dashboard_path' => '/api/v1/superapps/dashboard',
            'icon' => 'Wrench',
            'color' => 'blue',
            'sort_order' => 0,
            'is_active' => true,
        ];
    }
}
