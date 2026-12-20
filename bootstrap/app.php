<?php

use App\Http\Middleware\ForcePasswordChange;
use App\Http\Middleware\RoleMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->redirectGuestsTo(fn (): string => route('login'));
        $middleware->redirectUsersTo(fn (): string => route('dashboard'));

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'active_role' => RoleMiddleware::class,
            'force.password' => ForcePasswordChange::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request): bool => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (HttpException $e, Request $request) {
            if (! $request->is('logout') || $request->expectsJson()) {
                return null;
            }

            if ($e->getStatusCode() === 419) {
                return redirect()
                    ->route('login')
                    ->with('status', 'Sesi Anda sudah berakhir. Silakan masuk kembali.');
            }

            if ($e->getStatusCode() === 405 && $request->isMethod('GET')) {
                return redirect()->route('login');
            }

            return null;
        });
    })->create();