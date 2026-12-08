<?php

use App\Http\Middleware\BlockLogoutWhileImpersonating;
use App\Http\Middleware\MustVerifyEmail;
use App\Http\Middleware\ValidatePasswordResetToken;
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
        $middleware->alias([
            'password.reset.token' => ValidatePasswordResetToken::class,
            'must.verify.email' => MustVerifyEmail::class,
        ]);
        $middleware->append([
            BlockLogoutWhileImpersonating::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
