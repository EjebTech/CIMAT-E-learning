<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Tant que le matricule figure dans l'URL, un compte ne peut ouvrir que son propre espace.
 */
class EnsureOwnSpace
{
    public function handle(Request $request, Closure $next, string $parameter, string $guard): Response
    {
        $space = $request->route($parameter);
        $spaceId = $space instanceof Model ? $space->getKey() : $space;

        abort_unless((string) Auth::guard($guard)->id() === (string) $spaceId, 403);

        return $next($request);
    }
}
