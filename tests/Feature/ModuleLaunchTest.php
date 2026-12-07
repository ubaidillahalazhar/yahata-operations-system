<?php

namespace Tests\Feature;

use App\Enums\AccessEvent;
use App\Support\SsoTicket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModuleLaunchTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'tooling-sso-secret-untuk-test-minimal-32-karakter';

    public function test_buka_modul_mengarahkan_ke_sso_modul_dengan_tiket_sah(): void
    {
        $module = $this->toolingModule();
        $user = $this->employee();
        $user->modules()->attach($module);

        $response = $this->actingAs($user)->get('/open/TOOLING');

        $response->assertRedirect();
        $location = $response->headers->get('Location');
        $this->assertStringStartsWith('http://tooling.test/sso#tiket=', $location);

        $tiket = rawurldecode(substr($location, strlen('http://tooling.test/sso#tiket=')));
        $this->assertSame('90011', SsoTicket::verify($tiket, self::SECRET));

        $this->assertDatabaseHas('access_logs', [
            'event' => AccessEvent::OpenModule->value,
            'user_id' => $user->id,
            'module_id' => $module->id,
        ]);
    }

    public function test_admin_bisa_membuka_semua_modul_tanpa_dicentang(): void
    {
        $this->toolingModule();

        $this->actingAs($this->admin())->get('/open/TOOLING')
            ->assertRedirectContains('http://tooling.test/sso#tiket=');
    }

    public function test_user_tanpa_akses_ditolak(): void
    {
        $this->toolingModule();
        $user = $this->employee();

        $this->actingAs($user)->get('/open/TOOLING')
            ->assertRedirect('/')
            ->assertSessionHas('error');

        $this->assertDatabaseHas('access_logs', ['event' => AccessEvent::OpenModuleDenied->value, 'user_id' => $user->id]);
    }

    public function test_modul_nonaktif_ditolak_walaupun_ada_akses(): void
    {
        $module = $this->toolingModule(['is_active' => false]);
        $user = $this->employee();
        $user->modules()->attach($module);

        $this->actingAs($user)->get('/open/TOOLING')->assertRedirect('/')->assertSessionHas('error');
    }

    public function test_kunci_sso_belum_diisi_memberi_pesan_jelas(): void
    {
        $this->toolingModule(['code' => 'SAFETY', 'name' => 'Safety Patrol', 'app_url' => 'http://safety.test']);

        $this->actingAs($this->admin())->get('/open/SAFETY')
            ->assertRedirect('/')
            ->assertSessionHas('error', fn (string $message): bool => str_contains($message, 'SSO_SECRET_SAFETY'));
    }

    public function test_path_sso_khusus_tetap_dipakai(): void
    {
        $this->toolingModule(['sso_path' => '/auth/superapps?x=1#tiket={tiket}']);

        $this->actingAs($this->admin())->get('/open/TOOLING')
            ->assertRedirectContains('http://tooling.test/auth/superapps?x=1#tiket=');
    }

    public function test_modul_tidak_dikenal_404(): void
    {
        $this->actingAs($this->admin())->get('/open/TIDAKADA')->assertNotFound();
    }
}
