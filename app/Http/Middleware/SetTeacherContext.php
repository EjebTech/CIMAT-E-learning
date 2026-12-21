<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Le professeur connecté remplace le paramètre d'URL : les contrôleurs reçoivent toujours un Professeur,
 * et les vues le partagent.
 */
class SetTeacherContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $professeur = $request->user('prof');

        $route = $request->route();
        $others = $route->parameters();

        // Le compte connecté passe en premier : les contrôleurs reçoivent leurs paramètres dans cet ordre.
        foreach (array_keys($others) as $key) {
            $route->forgetParameter($key);
        }

        foreach (['professeur' => $professeur, ...$others] as $key => $value) {
            $route->setParameter($key, $value);
        }
        View::share('professeur', $professeur);

        return $next($request);
    }
}
