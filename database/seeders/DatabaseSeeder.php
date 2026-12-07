<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Isi awal YOS: 3 modul + 1 admin.
     *
     * Khusus laptop development — jangan dijalankan ke server online (password contoh
     * tertulis di AdminUserSeeder). Server: php artisan yos:admin <NIK> "<Nama>".
     */
    public function run(): void
    {
        $this->call([
            ModuleSeeder::class,
            AdminUserSeeder::class,
        ]);
    }
}
