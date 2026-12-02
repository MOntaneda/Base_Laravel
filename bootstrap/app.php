<?php

use App\Http\Middleware\SetTeamUrlDefaults;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function(){
            Route::middleware('web', 'auth')
                ->prefix('admin')
                ->name('admin.')
                ->group(base_path('routes/admin.php'));
        }
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Mantienes tu configuración actual de la web de Jetstream
        /* $middleware->web(append: [
            SetTeamUrlDefaults::class,
        ]); */

        // Solo dejas el alias de 'guest' y eliminas 'has.role'
        $middleware->alias([
            'guest' => \Illuminate\Auth\Middleware\RedirectIfAuthenticated::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Interceptamos el error 403 (Acceso Denegado) y lo redirigimos amigablemente
        $exceptions->render(function (AccessDeniedHttpException $e, Request $request) {
            if (auth()->check()) {
                return redirect()->route('home')->with('error', 'Aún no cuentas con un espacio asignado en el sistema. Contacta al administrador.');
            }

            return null;
        });
    })
    ->create();