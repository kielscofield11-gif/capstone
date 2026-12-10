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
    ->withMiddleware(function (Middleware $middleware) {
        // Wasmer Edge (and other reverse proxies/CDNs) terminate HTTPS and
        // forward the original scheme. Trust the proxy headers so generated
        // URLs and redirects stay HTTPS.
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'role' => \App\Http\Middleware\CheckRole::class,
            'active' => \App\Http\Middleware\EnsureAccountIsActive::class,
        ]);

        // Runs after the session starts (web group) so flashed old input from
        // a validation redirect can be scrubbed of array values before any
        // view echoes it via old().
        $middleware->web(append: [
            \App\Http\Middleware\SanitizeOldInput::class,
            // No-CLI hosts (Wasmer Edge): applies migrations + one-time
            // seeding on first request when AUTO_SETUP=true. No-op otherwise.
            \App\Http\Middleware\EnsureDatabaseBootstrapped::class,
        ]);

        $middleware->redirectGuestsTo('/login');

        // Already-signed-in users hitting a guest page (e.g. /login) must
        // land somewhere their role can actually open; the framework
        // default is /dashboard, which is secretary-only (403 for captains
        // and clients). Mirrors the post-login redirects in LoginController.
        $middleware->redirectUsersTo(function ($request) {
            return match ($request->user()?->role) {
                \App\Models\User::ROLE_CLIENT => route('portal.dashboard'),
                \App\Models\User::ROLE_CAPTAIN => route('reports.index'),
                default => route('dashboard'),
            };
        });
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
