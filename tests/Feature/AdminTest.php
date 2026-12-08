<?php

namespace Tests\Feature;

use App\Models\Module;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class AdminTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_biasa_tidak_bisa_membuka_menu_admin(): void
    {
        $this->actingAs($this->employee());

        $this->get('/admin/users')->assertRedirect('/');
        $this->get('/admin/modules')->assertRedirect('/');
        $this->get('/admin/access-logs')->assertRedirect('/');
    }

    public function test_admin_membuat_akun_dengan_akses_modul(): void
    {
        $module = $this->toolingModule();
        $this->actingAs($this->admin());

        $this->post('/admin/users', [
            'nik' => '90011',
            'username' => 'Budi.Santoso',
            'name' => 'Budi',
            'department' => 'Production',
            'role' => 'user',
            'modules' => [$module->id],
            'password' => 'sementara1',
            'password_confirmation' => 'sementara1',
        ])->assertSessionHasNoErrors();

        $user = User::query()->firstWhere('nik', '90011');
        $this->assertSame('budi.santoso', $user->username);
        $this->assertTrue($user->must_change_password);
        $this->assertTrue($user->canOpen($module));
        $this->assertTrue(Hash::check('sementara1', $user->password));
    }

    public function test_nik_wajib_unik(): void
    {
        $this->employee();
        $this->actingAs($this->admin());

        $this->post('/admin/users', [
            'nik' => '90011', 'username' => 'ganda', 'name' => 'Ganda', 'role' => 'user',
            'password' => 'sementara1', 'password_confirmation' => 'sementara1',
        ])->assertSessionHasErrors('nik');
    }

    public function test_username_wajib_unik_valid_dan_tidak_bentrok_dengan_nik(): void
    {
        $this->employee();
        $this->actingAs($this->admin());
        $base = ['nik' => '90022', 'name' => 'Ganda', 'role' => 'user', 'password' => 'sementara1', 'password_confirmation' => 'sementara1'];

        $this->post('/admin/users', [...$base, 'username' => ''])->assertSessionHasErrors('username');
        $this->post('/admin/users', [...$base, 'username' => 'BUDI'])->assertSessionHasErrors('username');
        $this->post('/admin/users', [...$base, 'username' => '12345'])->assertSessionHasErrors('username');
        $this->post('/admin/users', [...$base, 'nik' => 'budi', 'username' => 'ganda'])->assertSessionHasErrors('nik');
    }

    public function test_admin_terakhir_tidak_bisa_diturunkan_atau_dihapus(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin);

        $this->put("/admin/users/{$admin->id}", ['nik' => $admin->nik, 'name' => $admin->name, 'role' => 'user'])
            ->assertSessionHas('error');
        $this->assertTrue($admin->fresh()->isAdmin());
    }

    public function test_reset_password_mewajibkan_ganti(): void
    {
        $user = $this->employee();
        $this->actingAs($this->admin());

        $this->put("/admin/users/{$user->id}/password", ['password' => 'resetbaru1', 'password_confirmation' => 'resetbaru1'])
            ->assertSessionHasNoErrors();

        $this->assertTrue($user->fresh()->must_change_password);
    }

    public function test_nonaktifkan_user(): void
    {
        $user = $this->employee();
        $this->actingAs($this->admin());

        $this->put("/admin/users/{$user->id}/status")->assertSessionHas('success');
        $this->assertFalse($user->fresh()->isActive());
    }

    public function test_tambah_modul_dan_kode_tidak_bisa_diganti(): void
    {
        $this->actingAs($this->admin());

        $this->post('/admin/modules', [
            'code' => 'safety',
            'name' => 'Safety Patrol',
            'app_url' => 'http://192.168.1.12:8002/',
            'sso_path' => '/sso#tiket={tiket}',
            'dashboard_path' => '/api/v1/superapps/dashboard',
            'icon' => 'ShieldCheck',
            'color' => 'emerald',
            'sort_order' => '',
            'is_active' => true,
        ])->assertSessionHasNoErrors();

        $module = Module::query()->firstWhere('code', 'SAFETY');
        $this->assertSame('http://192.168.1.12:8002', $module->app_url);
        $this->assertSame(0, $module->sort_order);

        $this->put('/admin/modules/SAFETY', [
            'code' => 'GANTI',
            'name' => 'Safety Patrol YFI',
            'app_url' => 'http://192.168.1.12:8002',
            'sso_path' => '/sso#tiket={tiket}',
            'icon' => 'HardHat',
            'color' => 'amber',
            'is_active' => false,
        ])->assertSessionHasNoErrors();

        $module->refresh();
        $this->assertSame('SAFETY', $module->code);
        $this->assertSame('Safety Patrol YFI', $module->name);
        $this->assertNull($module->dashboard_path);
        $this->assertFalse($module->is_active);
    }

    public function test_path_sso_wajib_memuat_tiket(): void
    {
        $this->actingAs($this->admin());

        $this->post('/admin/modules', [
            'code' => 'MACHINE', 'name' => 'Machine', 'app_url' => 'http://machine.test',
            'sso_path' => '/sso', 'icon' => 'Factory', 'color' => 'violet', 'is_active' => true,
        ])->assertSessionHasErrors('sso_path');
    }

    public function test_tes_koneksi_modul(): void
    {
        Http::fake(['tooling.test/*' => Http::response(['data' => ['kpis' => [['label' => 'A', 'value' => 1]]]])]);
        $this->toolingModule();
        $this->actingAs($this->admin());

        $this->post('/admin/modules/TOOLING/test')->assertSessionHas('success');
    }

    public function test_halaman_admin_terbuka(): void
    {
        $this->toolingModule();
        $this->actingAs($this->admin());

        $this->get('/admin/users')->assertOk();
        $this->get('/admin/modules')->assertOk();
        $this->get('/admin/access-logs?event=login&module=TOOLING&search=000')->assertOk();
    }
}
