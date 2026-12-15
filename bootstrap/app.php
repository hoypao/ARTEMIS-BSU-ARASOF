<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(\App\Http\Middleware\RedirectRetiredPracticeHost::class);

        // Legacy-compatible CSRF check (accepts the `csrf_token` field name).
        $middleware->web(append: [\App\Http\Middleware\RetireTestStudentSession::class], replace: [
            \Illuminate\Foundation\Http\Middleware\PreventRequestForgery::class => \App\Http\Middleware\VerifyCsrfToken::class,
        ]);

        // Public, tokenless JSON endpoints (same as the legacy system —
        // read-only lookups that never mutate account state).
        $middleware->validateCsrfTokens(except: [
            'chat',
            'track/lookup',
        ]);

        // Role-based access control, e.g. ->middleware('role:student').
        $middleware->alias([
            'role' => \App\Http\Middleware\EnsureRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*')
                || ($request->is('training', 'training/*') && $request->expectsJson()),
        );
    })->create();
