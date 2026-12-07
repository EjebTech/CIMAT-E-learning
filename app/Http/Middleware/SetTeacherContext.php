<?php

namespace App\Http\Middleware;

use App\Models\Professeur;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Identifie le professeur à partir du matricule présent dans l'URL
 * et le rend disponible aux vues et à la génération des routes nommées.
 */
class SetTeacherContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $professeur = $request->route('professeur');

        if ($professeur instanceof Professeur) {
            URL::defaults(['professeur' => $professeur->getKey()]);
            View::share('professeur', $professeur);
        }

        return $next($request);
    }
}
