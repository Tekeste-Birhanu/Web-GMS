<?php

use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\EnsureGoogleUserProfileIsComplete;
use App\Http\Middleware\PreventBackHistory;
use App\Http\Middleware\SetLocale;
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
        $middleware->web(append: [
            SetLocale::class,
            PreventBackHistory::class,
        ]);
        $middleware->validateCsrfTokens(except: [
            'payments/chapa/webhook',
        ]);

        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
            'role' => EnsureUserHasRole::class,
            'profile.completed' => EnsureGoogleUserProfileIsComplete::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->report(function (\Throwable $exception): void {
            logger()->error('Unhandled exception', [
                'exception' => $exception::class,
                'message' => $exception->getMessage(),
                'url' => request()?->fullUrl(),
                'user_id' => auth()->id(),
            ]);
        });
    })->create();
