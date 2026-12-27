<?php

use App\Http\Middleware\RateLimitClientRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'abilities' => CheckAbilities::class,
            'client.throttle' => RateLimitClientRequests::class,
        ]);

        // This app has no "login" route (API-only) — never attempt a
        // redirect for guests, just let AuthenticationException render
        // as the JSON 401 configured below.
        $middleware->redirectGuestsTo(fn () => null);

        // Behind the host nginx (TLS) -> container nginx (plain HTTP) hop in
        // production. Without this, generated URLs (asset(), Vite tags) come
        // back as http:// and get blocked as mixed content on the https: page.
        $middleware->trustProxies(at: '*');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
    })->create();
