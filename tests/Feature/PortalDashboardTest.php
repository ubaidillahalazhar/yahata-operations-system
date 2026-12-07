<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Inertia\Inertia;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class PortalDashboardTest extends TestCase
{
    use RefreshDatabase;

    private const API_KEY = 'tooling-api-key-untuk-test-minimal-32-karakter-x';

    /** Contoh respons nyata GET /api/v1/superapps/dashboard dari Control Stock Tooling. */
    private function toolingPayload(): array
    {
        return ['data' => [
            'total_items' => 37,
            'stock' => ['order' => 6, 'secure' => 31, 'empty' => 2, 'shortage_qty' => 14],
            'life' => ['tracked' => 20, 'red' => 3, 'yellow' => 5, 'urgent' => 1],
            'damage_reports' => ['today' => 2, 'this_month' => 18, 'needs_review' => 0],
            'generated_at' => '2026-12-02T09:30:00+07:00',
            'app_url' => 'http://tooling.test',
        ]];
    }

    public function test_beranda_hanya_menampilkan_modul_yang_boleh_dibuka(): void
    {
        $tooling = $this->toolingModule();
        $this->toolingModule(['code' => 'SAFETY', 'name' => 'Safety Patrol']);
        $user = $this->employee();
        $user->modules()->attach($tooling);

        $this->actingAs($user)->get('/beranda')
            ->assertInertia(fn (Assert $page) => $page
                ->component('Portal')
                ->has('modules', 1)
                ->where('modules.0.code', 'TOOLING')
                ->where('modules.0.sso_ready', true)
                ->missing('dashboards'));
    }

    public function test_dashboard_gabungan_membaca_api_tooling_dengan_kunci(): void
    {
        Http::fake(['tooling.test/*' => Http::response($this->toolingPayload())]);
        $this->toolingModule();

        $this->actingAs($this->admin())->get('/beranda')
            ->assertInertia(fn (Assert $page) => $page
                ->loadDeferredProps(fn (Assert $reload) => $reload
                    ->where('dashboards.TOOLING.status', 'ok')
                    ->where('dashboards.TOOLING.kpis.1.key', 'stock_order')
                    ->where('dashboards.TOOLING.kpis.1.value', 6)
                    ->where('dashboards.TOOLING.kpis.1.tone', 'red')
                    ->where('dashboards.TOOLING.attention', 3)
                    ->where('dashboards.TOOLING.generated_at', '2026-12-02T09:30:00+07:00')));

        Http::assertSent(fn (Request $request): bool => $request->url() === 'http://tooling.test/api/v1/superapps/dashboard'
            && $request->header('X-Superapps-Key') === [self::API_KEY]);
    }

    public function test_hasil_dicache_dan_header_perbarui_memaksa_ambil_ulang(): void
    {
        Http::fake(['tooling.test/*' => Http::response($this->toolingPayload())]);
        $this->toolingModule();
        $this->actingAs($this->admin());

        $this->partialDashboards();
        $this->partialDashboards();
        Http::assertSentCount(1);

        $this->partialDashboards(['X-YOS-Fresh' => '1']);
        Http::assertSentCount(2);

        // Dibatasi: perbarui paksa berikutnya dalam 15 detik memakai cache lagi.
        $this->partialDashboards(['X-YOS-Fresh' => '1']);
        Http::assertSentCount(2);
    }

    public function test_kunci_api_ditolak_modul_menampilkan_pesan_jelas(): void
    {
        Http::fake(['tooling.test/*' => Http::response(['message' => 'Kunci API tidak valid.'], 401)]);
        $this->toolingModule();

        $data = $this->actingAs($this->admin())->partialDashboards()->json('props.dashboards.TOOLING');

        $this->assertSame('error', $data['status']);
        $this->assertStringContainsString('API_KEY_TOOLING', $data['message']);
    }

    public function test_modul_mati_tidak_merusak_beranda(): void
    {
        Http::fake(['tooling.test/*' => fn () => throw new ConnectionException('timeout')]);
        $this->toolingModule();

        $data = $this->actingAs($this->admin())->partialDashboards()->json('props.dashboards.TOOLING');

        $this->assertSame('error', $data['status']);
        $this->assertStringContainsString('tidak dapat dihubungi', $data['message']);
    }

    public function test_kunci_api_belum_diisi_tidak_memanggil_modul(): void
    {
        Http::fake();
        $this->toolingModule(['code' => 'SAFETY', 'name' => 'Safety Patrol']);

        $data = $this->actingAs($this->admin())->partialDashboards()->json('props.dashboards.SAFETY');

        $this->assertSame('no_key', $data['status']);
        Http::assertNothingSent();
    }

    public function test_format_standar_kpis_untuk_modul_baru(): void
    {
        config(['yos.dashboard.api_keys.SAFETY' => str_repeat('s', 40)]);
        Http::fake(['safety.test/*' => Http::response(['data' => ['kpis' => [
            ['key' => 'open', 'label' => 'Temuan terbuka', 'value' => 4, 'tone' => 'red', 'hint' => '2 lewat batas waktu'],
            ['label' => 'Patroli minggu ini', 'value' => 12],
            ['label' => 'Tidak valid tanpa value'],
        ]]])]);
        $this->toolingModule(['code' => 'SAFETY', 'name' => 'Safety Patrol', 'app_url' => 'http://safety.test']);

        $data = $this->actingAs($this->admin())->partialDashboards()->json('props.dashboards.SAFETY');

        $this->assertSame('ok', $data['status']);
        $this->assertCount(2, $data['kpis']);
        $this->assertSame(['key' => 'open', 'label' => 'Temuan terbuka', 'value' => 4, 'tone' => 'red', 'hint' => '2 lewat batas waktu'], $data['kpis'][0]);
        $this->assertSame('slate', $data['kpis'][1]['tone']);
        $this->assertSame(1, $data['attention']);
    }

    public function test_format_lain_diambil_angkanya_otomatis(): void
    {
        config(['yos.dashboard.api_keys.MACHINE' => str_repeat('m', 40)]);
        Http::fake(['machine.test/*' => Http::response(['data' => [
            'machines' => ['running' => 18, 'stop' => 3],
            'id' => 99,
            'generated_at' => '2026-12-04T08:00:00+07:00',
        ]])]);
        $this->toolingModule(['code' => 'MACHINE', 'name' => 'Machine Activity', 'app_url' => 'http://machine.test']);

        $data = $this->actingAs($this->admin())->partialDashboards()->json('props.dashboards.MACHINE');

        $this->assertSame('ok', $data['status']);
        $this->assertSame(['Machines · Running', 'Machines · Stop'], array_column($data['kpis'], 'label'));
    }

    private function partialDashboards(array $headers = []): TestResponse
    {
        return $this->get('/beranda', [
            'X-Inertia' => 'true',
            'X-Inertia-Version' => (string) Inertia::getVersion(),
            'X-Inertia-Partial-Component' => 'Portal',
            'X-Inertia-Partial-Data' => 'dashboards',
            ...$headers,
        ])->assertOk();
    }
}
