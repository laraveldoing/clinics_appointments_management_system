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
        $inCodespaces = filter_var(getenv('CODESPACES') ?: false, FILTER_VALIDATE_BOOLEAN);
        $onRender = filter_var(getenv('RENDER') ?: false, FILTER_VALIDATE_BOOLEAN);

        if ($inCodespaces) {
            $middleware->trustProxies(at: '*');
        } elseif ($onRender) {
            $middleware->trustProxies(
                at: '*',
                headers: Request::HEADER_X_FORWARDED_PROTO,
            );
        }
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
