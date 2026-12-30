<?php

use App\Http\Middleware\ContentSecurityPolicyHeader;
use App\Http\Middleware\LanguageMiddleware;
use App\Http\Middleware\RobotsHeader;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        using: function (): void {
            Route::middleware('web')->group(base_path('routes/web.php'));
            Route::middleware('web')->group(base_path('routes/auth.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware
            ->append(SecurityHeaders::class)
            ->appendToGroup('web', ContentSecurityPolicyHeader::class)
            ->appendToGroup('web', LanguageMiddleware::class)
            ->appendToGroup('web', RobotsHeader::class)
            ->preventRequestForgery(except: [
                // One per realm; the provider posts here, not a browser.
                'auth/*/backchannel-logout',
            ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
