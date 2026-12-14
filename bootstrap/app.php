<?php

/*
 * bootstrap/app.php — wires the app together: which route files exist and which middleware runs.
 * Level 45: statefulApi() lets the Vue app log in with Laravel's normal session cookie (Sanctum SPA auth).
 * Level 82: channels: routes/channels.php + the POST /broadcasting/auth endpoint Echo calls.
 */

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        channels: __DIR__.'/../routes/channels.php', // level 82: private/presence channel auth
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Sanctum SPA (level 45): requests coming FROM our own page (see config/sanctum.php "stateful")
        // get sessions + cookies + CSRF protection on /api routes, just like web routes.
        $middleware->statefulApi();

        // A guest opening a protected NON-JSON URL goes to the Vue login page (JSON calls just get 401).
        $middleware->redirectGuestsTo('/login');

        // spatie/laravel-permission (level 52): short names to protect routes by role or permission,
        // e.g. ->middleware('permission:users.view')
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
