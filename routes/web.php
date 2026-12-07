<?php

use App\Http\Controllers\Admin\AccessLogController;
use App\Http\Controllers\Admin\ModuleController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ModuleLaunchController;
use App\Http\Controllers\ModuleViewController;
use App\Http\Controllers\PortalController;
use Illuminate\Support\Facades\Route;

// 1. Tamu: login dengan NIK + password.
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.store');
});

// 2. Wajib login + akun aktif.
Route::middleware(['auth', 'account.usable'])->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/account/password', [AuthController::class, 'editPassword'])->name('account.password.edit');
    Route::put('/account/password', [AuthController::class, 'updatePassword'])->name('account.password.update');

    // "/" langsung membuka modul pertama di menu PORTAL.
    Route::get('/', HomeController::class)->name('home');

    // Halaman modul: dashboard asli modul di dalam YOS (iframe), atau kartu status bila belum siap.
    Route::get('/m/{module}', ModuleViewController::class)->name('modules.show');

    // Beranda kartu angka lama — disembunyikan dari menu, belum dihapus.
    Route::get('/beranda', PortalController::class)->name('portal.overview');

    // "Pintu" SSO: buat tiket lalu arahkan ke modul. Dibatasi agar tidak bisa dipakai membanjiri tiket.
    Route::get('/open/{module}', ModuleLaunchController::class)
        ->middleware('throttle:30,1')
        ->name('modules.open');

    // 3. Khusus Admin YOS.
    Route::middleware('admin')->prefix('admin')->name('admin.')->group(function (): void {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])->whereNumber('user')->name('users.update');
        Route::put('/users/{user}/password', [UserController::class, 'resetPassword'])->whereNumber('user')->name('users.password');
        Route::put('/users/{user}/status', [UserController::class, 'toggleStatus'])->whereNumber('user')->name('users.status');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->whereNumber('user')->name('users.destroy');

        Route::get('/modules', [ModuleController::class, 'index'])->name('modules.index');
        Route::post('/modules', [ModuleController::class, 'store'])->name('modules.store');
        Route::put('/modules/{module}', [ModuleController::class, 'update'])->name('modules.update');
        Route::delete('/modules/{module}', [ModuleController::class, 'destroy'])->name('modules.destroy');
        Route::post('/modules/{module}/test', [ModuleController::class, 'test'])
            ->middleware('throttle:10,1')
            ->name('modules.test');

        Route::get('/access-logs', [AccessLogController::class, 'index'])->name('access-logs.index');
    });
});
