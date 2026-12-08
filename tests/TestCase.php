<?php

namespace Tests;

use App\Models\Module;
use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
    }

    protected function admin(array $attributes = []): User
    {
        return User::factory()->admin()->create(['nik' => '000001', 'username' => 'admin', 'name' => 'Admin Test', ...$attributes]);
    }

    protected function employee(array $attributes = []): User
    {
        return User::factory()->create(['nik' => '90011', 'username' => 'budi', 'name' => 'Budi Karyawan', ...$attributes]);
    }

    protected function toolingModule(array $attributes = []): Module
    {
        return Module::factory()->create($attributes);
    }
}
