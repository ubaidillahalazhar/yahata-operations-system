<?php

namespace Tests\Feature;

use App\Enums\AccessEvent;
use App\Models\AccessLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_wajib_login(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->get('/admin/users')->assertRedirect('/login');
    }

    public function test_login_dengan_nik_dan_password(): void
    {
        $user = $this->employee(['password' => 'rahasia123']);

        $this->post('/login', ['login' => ' 90011 ', 'password' => 'rahasia123'])->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);
        $this->assertDatabaseHas('access_logs', ['event' => AccessEvent::Login->value, 'user_id' => $user->id]);
    }

    public function test_login_dengan_username_tanpa_beda_huruf_besar_kecil(): void
    {
        $user = $this->employee(['password' => 'rahasia123']);

        $this->post('/login', ['login' => ' Budi ', 'password' => 'rahasia123'])->assertRedirect('/');

        $this->assertAuthenticatedAs($user);
    }

    public function test_password_salah_ditolak_dan_dicatat(): void
    {
        $this->employee(['password' => 'rahasia123']);

        $this->post('/login', ['login' => '90011', 'password' => 'salah'])->assertSessionHasErrors('login');

        $this->assertGuest();
        $this->assertSame(1, AccessLog::query()->where('event', AccessEvent::LoginFailed)->count());
    }

    public function test_akun_nonaktif_tidak_bisa_login(): void
    {
        $this->employee(['password' => 'rahasia123', 'status' => 'disabled']);

        $this->post('/login', ['login' => '90011', 'password' => 'rahasia123'])->assertSessionHasErrors('login');

        $this->assertGuest();
    }

    public function test_login_dikunci_setelah_5_kali_salah(): void
    {
        $this->employee(['password' => 'rahasia123']);

        foreach (range(1, 5) as $i) {
            $this->post('/login', ['login' => '90011', 'password' => 'salah']);
        }

        $this->post('/login', ['login' => '90011', 'password' => 'rahasia123'])
            ->assertSessionHasErrors(['login' => 'Terlalu banyak percobaan gagal. Coba lagi dalam 5 menit.']);
        $this->assertGuest();
    }

    public function test_wajib_ganti_password_sebelum_membuka_halaman_lain(): void
    {
        $user = $this->employee(['password' => 'sementara1', 'must_change_password' => true]);

        $this->post('/login', ['login' => '90011', 'password' => 'sementara1'])->assertRedirect('/account/password');
        $this->get('/')->assertRedirect('/account/password');

        $this->put('/account/password', [
            'current' => 'sementara1',
            'password' => 'passwordbaru1',
            'password_confirmation' => 'passwordbaru1',
        ])->assertRedirect('/');

        $this->assertFalse($user->fresh()->must_change_password);
        $this->get('/')->assertOk();
    }

    public function test_akun_dinonaktifkan_saat_login_langsung_diputus(): void
    {
        $user = $this->employee();
        $this->actingAs($user);
        $user->update(['status' => 'disabled']);

        $this->get('/')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_logout(): void
    {
        $this->actingAs($this->employee());

        $this->post('/logout')->assertRedirect('/login');
        $this->assertGuest();
    }
}
