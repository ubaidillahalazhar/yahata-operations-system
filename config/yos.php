<?php

/*
 * Yahata Operation System (YOS) — pusat login & dashboard gabungan.
 *
 * YOS = "Superapps YFI" pada docs/SUPERAPPS.md di tiap modul. Formatnya tidak berubah, jadi modul
 * yang sudah mengikuti panduan Superapps langsung bisa tersambung tanpa mengubah kodenya.
 *
 * Kunci rahasia TIDAK disimpan di database dan tidak bisa dilihat dari web. Kunci dibaca dari .env
 * per kode modul:
 *   SSO_SECRET_<KODE> → menandatangani tiket "pintu" (= SSO_SECRET di .env modul)
 *   API_KEY_<KODE>    → membaca angka "jendela" dashboard (= SUPERAPPS_API_KEY di .env modul)
 * Contoh kode TOOLING: SSO_SECRET_TOOLING dan API_KEY_TOOLING.
 */

$keysWithPrefix = static function (string $prefix): array {
    $found = [];
    $sources = [getenv() ?: [], $_ENV, $_SERVER];

    foreach ($sources as $source) {
        foreach ($source as $name => $value) {
            if (is_string($name) && is_string($value) && str_starts_with($name, $prefix) && trim($value) !== '') {
                $found[strtoupper(substr($name, strlen($prefix)))] = trim($value);
            }
        }
    }

    return $found;
};

return [

    'sso' => [
        // Masa berlaku tiket (detik). Modul menolak tiket yang berlaku > 120 detik ke depan.
        'ttl' => 60,

        // Halaman tujuan default di modul. {tiket} diganti tiket asli.
        'default_path' => '/sso#tiket={tiket}',

        'secrets' => $keysWithPrefix('SSO_SECRET_'),
    ],

    'dashboard' => [
        // Endpoint "jendela" default di modul (lihat docs/SUPERAPPS.md modul).
        'default_path' => '/api/v1/superapps/dashboard',

        // Header kunci API yang dikirim ke modul.
        'header' => 'X-Superapps-Key',

        // Angka ringkasan disimpan sementara agar modul tidak dipanggil setiap halaman dibuka.
        'cache_seconds' => (int) env('YOS_DASHBOARD_CACHE', 120),

        // Modul lambat / mati tidak boleh membuat portal ikut lambat.
        'timeout' => (int) env('YOS_DASHBOARD_TIMEOUT', 5),

        'api_keys' => $keysWithPrefix('API_KEY_'),
    ],

    // Minimal panjang kunci (sama dengan aturan di modul).
    'min_key_length' => 32,

];
