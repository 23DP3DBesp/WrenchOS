<?php

use App\Http\Middleware\RequirePlatformRole;
use App\Http\Middleware\RequireRole;
use App\Http\Middleware\RequireServiceAdmin;
use App\Http\Middleware\ResolveServiceContext;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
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
        $middleware->statefulApi();
        $middleware->alias([
            'role' => RequireRole::class,
            'service' => ResolveServiceContext::class,
            'service_admin' => RequireServiceAdmin::class,
            'platform_creator' => RequirePlatformRole::class,
        ]);
        $middleware->appendToPriorityList(
            AuthenticatesRequests::class,
            ResolveServiceContext::class,
        );
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
