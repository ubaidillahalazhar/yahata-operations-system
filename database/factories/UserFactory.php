<?php

namespace Database\Factories;

use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    protected $model = User::class;

    public function definition(): array
    {
        return [
            'nik' => (string) fake()->unique()->numberBetween(100000, 999999),
            'username' => 'user'.fake()->unique()->numberBetween(1000, 999999),
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'department' => 'Production',
            'role' => User::ROLE_USER,
            'status' => UserStatus::Active,
            'password' => 'password123',
            'must_change_password' => false,
        ];
    }

    public function admin(): static
    {
        return $this->state(['role' => User::ROLE_ADMIN]);
    }

    public function disabled(): static
    {
        return $this->state(['status' => UserStatus::Disabled]);
    }
}
