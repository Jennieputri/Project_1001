<?php

use App\Http\Middleware\EnforceSessionIntegrity;
use App\Http\Middleware\GuardDataEndpoint;
use App\Http\Middleware\IdentifyPlayer;
use App\Http\Middleware\SecureHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\Middleware\StartSession;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void
    {
        $middleware->append(SecureHeaders::class);
        $middleware->appendToGroup('web', EnforceSessionIntegrity::class);
        $middleware->appendToPriorityList(StartSession::class, EnforceSessionIntegrity::class);
        $middleware->alias([
            'data.guard' => GuardDataEndpoint::class,
            'player' => IdentifyPlayer::class,
        ]);
        $middleware->redirectGuestsTo(fn (): string => route('admin.login'));
        $middleware->redirectUsersTo(fn (): string => route('admin.dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void
    {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request): bool => $request->is('ajax/*') || $request->expectsJson(),
        );
    })->create();
