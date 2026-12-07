<?php

use App\Enums\UserStatus;
use App\Models\Module;
use App\Models\User;
use App\Support\SsoTicket;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;

/*
 * Buat kunci acak untuk SSO_SECRET / API_KEY (48 karakter).
 *   php artisan yos:kunci
 */
Artisan::command('yos:kunci {--jumlah=2 : Berapa kunci yang dibuat}', function () {
    $this->info('Kunci acak (masing-masing hanya untuk SATU variabel, jangan dipakai ulang):');

    foreach (range(1, max(1, (int) $this->option('jumlah'))) as $i) {
        $this->line('  '.Str::random(48));
    }

    $this->newLine();
    $this->line('Pasangan per modul, contoh TOOLING:');
    $this->line('  .env YOS     : SSO_SECRET_TOOLING=<kunci 1>   API_KEY_TOOLING=<kunci 2>');
    $this->line('  .env modul   : SSO_SECRET=<kunci 1>           SUPERAPPS_API_KEY=<kunci 2>');
    $this->comment('Kirim kunci ke tim modul lewat pesan pribadi, jangan lewat grup / git.');
})->purpose('Buat kunci acak untuk SSO_SECRET_<KODE> dan API_KEY_<KODE>');

/*
 * Buat / pulihkan akun admin YOS dari terminal (mis. server baru atau semua admin terkunci).
 *   php artisan yos:admin 000001 "Nama Admin"
 */
Artisan::command('yos:admin {nik : NIK karyawan} {name? : Nama lengkap}', function () {
    $nik = trim((string) $this->argument('nik'));

    if (! preg_match('/^[0-9A-Za-z.\-]{1,30}$/', $nik)) {
        $this->error('NIK hanya boleh angka/huruf (boleh titik atau strip), maksimal 30 karakter.');

        return 1;
    }

    $user = User::query()->firstWhere('nik', $nik);
    $name = trim((string) ($this->argument('name') ?: $user?->name ?: $this->ask('Nama lengkap')));
    $password = (string) $this->secret('Password sementara (minimal 8 karakter)');

    if (mb_strlen($password) < 8 || $name === '') {
        $this->error('Nama wajib diisi dan password minimal 8 karakter.');

        return 1;
    }

    $user ??= new User(['nik' => $nik]);
    $user->forceFill([
        'name' => $name,
        'role' => User::ROLE_ADMIN,
        'status' => UserStatus::Active,
        'password' => $password,
        'must_change_password' => true,
    ])->save();

    $this->info("Admin YOS siap: NIK {$nik} ({$name}). Password wajib diganti saat login pertama.");

    return 0;
})->purpose('Buat atau pulihkan akun Admin YOS');

/*
 * Diagnosa SSO: buat tiket untuk NIK tertentu lalu tampilkan alamat tujuannya.
 *   php artisan yos:tiket TOOLING 000001
 */
Artisan::command('yos:tiket {kode : Kode modul, mis. TOOLING} {nik : NIK karyawan}', function () {
    $module = Module::query()->firstWhere('code', Module::normalizeCode($this->argument('kode')));

    if (! $module) {
        $this->error('Modul tidak ditemukan. Lihat kode di menu Admin → Modul.');

        return 1;
    }

    $secret = $module->ssoSecret();

    if ($secret === null) {
        $this->error($module->ssoSecretEnvName().' belum diisi di .env YOS (minimal 32 karakter).');

        return 1;
    }

    $tiket = SsoTicket::make(trim((string) $this->argument('nik')), $secret);

    $this->line('Tiket (berlaku 60 detik, sekali pakai):');
    $this->line('  '.$tiket);
    $this->line('Buka di browser:');
    $this->line('  '.$module->launchUrl($tiket));

    return 0;
})->purpose('Buat tiket SSO untuk uji coba sambungan ke modul');
