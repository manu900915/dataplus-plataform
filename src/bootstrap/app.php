<?php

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
        // Confía en los headers X-Forwarded-* del proxy inverso (nginx/openresty)
        // para que Laravel detecte HTTPS y genere URLs de assets con https://
        // (evita el "Mixed Content Blocking" del navegador).
        $middleware->trustProxies(at: '*');
        $middleware->web(append: [
            \App\Http\Middleware\SecurityHeaders::class,
        ]);
        $middleware->alias([
            'api.auth' => \App\Http\Middleware\AuthenticateApiToken::class,
        ]);
        // Redirigir invitados al login de Filament
        $middleware->redirectGuestsTo(fn () => route('admin.login'));
        // Redirigir autenticados fuera del login
        $middleware->redirectUsersTo('/admin');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
