<?php

namespace Tests\Feature;

use App\Support\SsoTicket;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ModuleViewTest extends TestCase
{
    use RefreshDatabase;

    private const SECRET = 'tooling-sso-secret-untuk-test-minimal-32-karakter';

    public function test_beranda_langsung_membuka_modul_pertama_yang_sso_nya_aktif(): void
    {
        // SAFETY urutan pertama tapi SSO_SECRET_SAFETY kosong → TOOLING yang dibuka.
        $this->toolingModule(['code' => 'SAFETY', 'name' => 'Safety Patrol', 'sort_order' => 1]);
        $this->toolingModule(['sort_order' => 2]);

        $this->actingAs($this->admin())->get('/')->assertRedirect('/m/TOOLING');
    }

    public function test_user_tanpa_modul_melihat_pesan_minta_akses(): void
    {
        $this->toolingModule();

        $this->actingAs($this->employee())->get('/')
            ->assertInertia(fn (Assert $page) => $page->component('Portal')->has('modules', 0));
    }

    public function test_menu_portal_berisi_modul_yang_boleh_dibuka(): void
    {
        $tooling = $this->toolingModule();
        $this->toolingModule(['code' => 'SAFETY', 'name' => 'Safety Patrol']);
        $user = $this->employee();
        $user->modules()->attach($tooling);

        $this->actingAs($user)->get('/m/TOOLING')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Modules/Show')
                ->has('nav_modules', 1)
                ->where('nav_modules.0.code', 'TOOLING')
                ->where('nav_modules.0.ready', true));
    }

    public function test_modul_siap_ditampilkan_di_iframe_lewat_sso_embed(): void
    {
        $this->toolingModule();

        $this->actingAs($this->admin())->get('/m/TOOLING')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Modules/Show')
                ->where('module.sso_ready', true)
                ->where('frame_url', route('modules.open', ['module' => 'TOOLING', 'embed' => 1]))
                ->where('dashboard', null));
    }

    public function test_modul_belum_siap_menampilkan_kartu_status(): void
    {
        $this->toolingModule(['code' => 'SAFETY', 'name' => 'Safety Patrol']);

        $this->actingAs($this->admin())->get('/m/SAFETY')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Modules/Show')
                ->where('module.sso_ready', false)
                ->where('module.sso_env', 'SSO_SECRET_SAFETY')
                ->where('frame_url', null)
                ->loadDeferredProps(fn (Assert $reload) => $reload->where('dashboard.status', 'no_key')));
    }

    public function test_halaman_modul_tanpa_akses_ditolak(): void
    {
        $this->toolingModule();

        $this->actingAs($this->employee())->get('/m/TOOLING')
            ->assertRedirect('/')
            ->assertSessionHas('error');
    }

    public function test_sso_embed_menambah_query_embed_sebelum_hash(): void
    {
        $this->toolingModule();

        $location = $this->actingAs($this->admin())->get('/open/TOOLING?embed=1')->headers->get('Location');

        $this->assertStringStartsWith('http://tooling.test/sso?embed=1#tiket=', $location);
        $tiket = rawurldecode(substr($location, strlen('http://tooling.test/sso?embed=1#tiket=')));
        $this->assertSame('000001', SsoTicket::verify($tiket, self::SECRET));
    }

    public function test_sso_embed_gagal_tidak_mengarah_ke_yos_di_dalam_iframe(): void
    {
        $this->toolingModule();

        $this->actingAs($this->employee())->get('/open/TOOLING?embed=1')->assertForbidden();
    }
}
