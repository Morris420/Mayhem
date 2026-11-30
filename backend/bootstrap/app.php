<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Lets requests from our Vue SPA (a "stateful" domain, see config/sanctum.php)
        // use Laravel's session cookie for authentication on the api routes.
        $middleware->statefulApi();

        // Read raw by the Google callback, which has no session to decrypt it with.
        $middleware->encryptCookies(except: ['google_oauth_state', 'google_oauth_via']);

        // On your Mac, `tailscale serve` passes phone requests on to `php artisan serve`
        // from 127.0.0.1 with X-Forwarded-Proto: https. Trusting that local hop lets Laravel
        // know the request really was https (secure cookies, correct URLs).
        $middleware->trustProxies(at: ['127.0.0.1', '::1']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*'),
        );
    })->create();
