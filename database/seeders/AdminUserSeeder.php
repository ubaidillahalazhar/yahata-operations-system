<?php

namespace Database\Seeders;

use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    /**
     * Admin awal untuk development. Agar SSO ke modul berhasil, akun di modul (mis. Control Stock
     * → Pengaturan Akun) harus diisi NIK yang SAMA: 000001.
     */
    public function run(): void
    {
        User::query()->firstOrCreate(['nik' => '000001'], [
            'username' => 'admin',
            'name' => 'Admin YOS',
            'email' => 'admin.yos@yahata.co.id',
            'department' => 'Production',
            'role' => User::ROLE_ADMIN,
            'status' => UserStatus::Active,
            'password' => 'yahata123',
            'must_change_password' => false,
        ]);
    }
}
