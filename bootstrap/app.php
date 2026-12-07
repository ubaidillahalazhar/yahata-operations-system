<?php

use App\Http\Middleware\EnsureAccountIsUsable;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RestrictToOfficeNetwork;
use App\Http\Middleware\UseClientIpHeader;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Paling awal (sebelum TrustProxies): IP asli dari header CDN bila OFFICE_CLIENT_IP_HEADER diisi.
        $middleware->prepend(UseClientIpHeader::class);

        // Di luar jaringan kantor langsung ditolak (sebelum sesi/halaman dimuat). /up tidak terkena.
        $middleware->web(prepend: [RestrictToOfficeNetwork::class]);

        $middleware->web(append: [
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);

        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
            'account.usable' => EnsureAccountIsUsable::class,
        ]);

        $middleware->redirectGuestsTo('/login');
        $middleware->redirectUsersTo('/');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Halaman yang lama terbuka → token CSRF kedaluwarsa.
        $exceptions->respond(function (Response $response, Throwable $exception, Request $request) {
            if ($response->getStatusCode() === 419) {
                return back()->with('error', 'Sesi halaman kedaluwarsa. Silakan ulangi.');
            }

            return $response;
        });
    })->create();
