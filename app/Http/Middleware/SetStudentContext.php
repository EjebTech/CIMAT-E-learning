<?php

namespace App\Http\Middleware;

use App\Models\Etudiant;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Symfony\Component\HttpFoundation\Response;

/**
 * Identifie l'étudiant à partir du matricule présent dans l'URL
 * et le rend disponible aux vues et à la génération des routes nommées.
 */
class SetStudentContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $etudiant = $request->route('etudiant');

        if ($etudiant instanceof Etudiant) {
            URL::defaults(['etudiant' => $etudiant->getKey()]);
            View::share('etudiant', $etudiant->loadMissing('groupesActuels'));
        }

        return $next($request);
    }
}
