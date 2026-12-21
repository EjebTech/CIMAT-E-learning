<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * L'étudiant connecté remplace le paramètre d'URL : les contrôleurs reçoivent toujours un Etudiant,
 * et les vues le partagent.
 */
class SetStudentContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $etudiant = $request->user('etudiant');

        $route = $request->route();
        $others = $route->parameters();

        // Le compte connecté passe en premier : les contrôleurs reçoivent leurs paramètres dans cet ordre.
        foreach (array_keys($others) as $key) {
            $route->forgetParameter($key);
        }

        foreach (['etudiant' => $etudiant, ...$others] as $key => $value) {
            $route->setParameter($key, $value);
        }
        View::share('etudiant', $etudiant->loadMissing('groupesActuels'));

        return $next($request);
    }
}
