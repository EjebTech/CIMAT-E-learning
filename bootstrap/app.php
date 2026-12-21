<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(function (Request $request): string {
            $ownSpace = [
                'admin' => fn (): string => route('Administrateur.tableau-de-bord'),
                'prof' => fn (): string => route('Professeur.tableau-de-bord', Auth::guard('prof')->user()),
                'etudiant' => fn (): string => route('Etudiant.tableau-de-bord', Auth::guard('etudiant')->user()),
            ];

            foreach ($ownSpace as $guard => $url) {
                if (Auth::guard($guard)->check()) {
                    $request->session()->flash('error', 'Cet espace est réservé à un autre profil : vous avez été redirigé vers le vôtre.');

                    return $url();
                }
            }

            return route('Connexion');
        });
        $middleware->redirectUsersTo(function (Request $request): string {
            return match (true) {
                Auth::guard('admin')->check() => route('Administrateur.tableau-de-bord'),
                Auth::guard('prof')->check() => route('Professeur.tableau-de-bord', Auth::guard('prof')->user()),
                Auth::guard('etudiant')->check() => route('Etudiant.tableau-de-bord', Auth::guard('etudiant')->user()),
                default => route('Connexion'),
            };
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
