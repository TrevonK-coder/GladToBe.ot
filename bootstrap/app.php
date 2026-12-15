<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Vercel terminates HTTPS in front of the container: trust its forwarded
        // headers so links, assets and secure cookies use https.
        $middleware->trustProxies(at: '*');

        $middleware->validateCsrfTokens(except: [
            'payments/mpesa/callback',
            'payments/mpesa/b2c/result',
            'payments/mpesa/b2c/timeout',
        ]);

        $middleware->alias([
            'role' => \App\Http\Middleware\EnsureUserHasRole::class,
            'feature' => \App\Http\Middleware\EnsureUserCanManageFeature::class,
            'vendor.approved' => \App\Http\Middleware\EnsureVendorApproved::class,
            'vendor.profile.complete' => \App\Http\Middleware\EnsureVendorProfileComplete::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
