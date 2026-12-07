<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OfficeNetworkTest extends TestCase
{
    use RefreshDatabase;

    public function test_di_luar_jaringan_kantor_ditolak_bila_aktif(): void
    {
        config(['office.restrict' => true, 'office.allowed_ips' => ['103.75.54.228']]);

        $this->withServerVariables(['REMOTE_ADDR' => '8.8.8.8'])->get('/login')->assertForbidden();
        $this->withServerVariables(['REMOTE_ADDR' => '103.75.54.228'])->get('/login')->assertOk();
    }

    public function test_health_check_tidak_terkena_filter(): void
    {
        config(['office.restrict' => true, 'office.allowed_ips' => ['103.75.54.228']]);

        $this->withServerVariables(['REMOTE_ADDR' => '8.8.8.8'])->get('/up')->assertOk();
    }
}
