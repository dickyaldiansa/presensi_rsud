<?php

use App\Http\Middleware\DevicePermissionsPolicy;
use App\Http\Middleware\EnsureAccountIsEnabled;
use App\Http\Middleware\EnsureUserIsAdmin;
use App\Http\Middleware\EnsureUserIsEmployee;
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
        $middleware->trustProxies(at: '*');
        $middleware->append(DevicePermissionsPolicy::class);
        $middleware->alias([
            'admin' => EnsureUserIsAdmin::class,
            'employee' => EnsureUserIsEmployee::class,
            'account.enabled' => EnsureAccountIsEnabled::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
