<?php

use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\ReloadWhenStylesheetsDiffer;
use App\Http\Middleware\SecurityHeaders;
use App\Support\SiteErrorPage;
use App\Support\TrustedHosts;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\AuthenticateSession;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->append(SecurityHeaders::class);

        // Tolak header Host asing (tautan reset kata sandi tidak bisa diracuni).
        // Tidak aktif di lingkungan local dan saat pengujian. Proxy tepercaya: config/trustedproxy.php.
        $middleware->trustHosts(at: TrustedHosts::patterns(...), subdomains: false);

        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->web(append: [
            // Sesi di perangkat lain berakhir saat kata sandi diganti atau direset.
            AuthenticateSession::class,
            HandleAppearance::class,
            HandleInertiaRequests::class,
            // Pindah antara panel admin dan situs publik (atau antartema) butuh muat ulang penuh agar CSS-nya ikut.
            ReloadWhenStylesheetsDiffer::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Galat di situs publik (404, 403, 429, 500, 503) tampil dengan tema terpilih.
        $exceptions->respond(
            fn (Response $response, Throwable $e, Request $request): Response => app(SiteErrorPage::class)->respond($request, $response) ?? $response,
        );
    })->create();
