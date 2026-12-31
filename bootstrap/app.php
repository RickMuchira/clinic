<?php

use App\Http\Middleware\EnforceBranchAccess;
use App\Http\Middleware\HandleAppearance;
use App\Http\Middleware\HandleInertiaRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\AddLinkHeadersForPreloadedAssets;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Trust the proxy that dials the app directly (the v0 preview gateway, a load
        // balancer, ...) for its RFC 7239 "Forwarded" header only. That header carries
        // the public host and scheme; honouring X-Forwarded-Host instead would pick up
        // the internal sandbox hostname, and trusting both makes Symfony reject the
        // request when the two disagree. Without this, @vite emits unreachable
        // http://sb-....vercel.run asset URLs and the SPA never loads.
        $middleware->trustProxies(at: '*', headers: Request::HEADER_FORWARDED);

        $middleware->encryptCookies(except: ['appearance', 'sidebar_state']);

        $middleware->web(append: [
            EnforceBranchAccess::class,
            HandleAppearance::class,
            HandleInertiaRequests::class,
            AddLinkHeadersForPreloadedAssets::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
