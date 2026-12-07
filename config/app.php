<?php

/*
 * Sejak Laravel 11, nilai yang tidak didefinisikan di sini otomatis diambil dari
 * konfigurasi default framework (vendor/laravel/framework/config/app.php).
 * File ini hanya menimpa nilai yang spesifik untuk YOS.
 */

return [

    'name' => env('APP_NAME', 'Yahata Operation System'),

    'short_name' => env('APP_SHORT_NAME', 'YOS'),

    'company' => env('APP_COMPANY', 'PT. Yahata Fastener Indonesia'),

    'env' => env('APP_ENV', 'production'),

    'debug' => (bool) env('APP_DEBUG', false),

    'url' => env('APP_URL', 'http://localhost'),

    'timezone' => env('APP_TIMEZONE', 'Asia/Jakarta'),

    'locale' => env('APP_LOCALE', 'id'),

    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'en'),

    'faker_locale' => env('APP_FAKER_LOCALE', 'id_ID'),

];
