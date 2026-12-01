<?php

use App\Http\Middleware\ConfigureTrustedProxies;
use App\Http\Middleware\EnsureRole;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->alias(['role' => EnsureRole::class]);
        // Di-append (setelah middleware bawaan) agar pengaturan ini yang berlaku.
        $middleware->append(ConfigureTrustedProxies::class);
        $middleware->append(SecurityHeaders::class);
        $middleware->redirectGuestsTo(fn () => route('staff.login'));
        $middleware->redirectUsersTo(fn () => auth()->user()->homeUrl());
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();