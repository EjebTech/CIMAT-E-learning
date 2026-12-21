<?php

namespace App\Http\Controllers;

use App\Http\Requests\FormConnexionRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class LoginController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    /**
     * Guards essayés dans cet ordre : le premier compte qui correspond l'emporte.
     *
     * @var array<string, string>
     */
    private const GUARDS = [
        'admin' => 'EmailAdmin',
        'prof' => 'EmailProf',
        'etudiant' => 'EmailEtud',
    ];

    public function connexion()
    {
        foreach (array_keys(self::GUARDS) as $guard) {
            if (Auth::guard($guard)->check()) {
                return $this->redirectionVersEspace($guard);
            }
        }

        return view('Authentification.index');
    }

    public function authentifier(FormConnexionRequest $request): RedirectResponse
    {
        $email = $request->string('email')->toString();
        $password = $request->string('password')->toString();
        $key = Str::lower($email).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            throw ValidationException::withMessages([
                'email' => 'Trop de tentatives. Réessayez dans '.RateLimiter::availableIn($key).' secondes.',
            ]);
        }

        foreach (self::GUARDS as $guard => $emailColumn) {
            if (! Auth::guard($guard)->attempt([$emailColumn => $email, 'password' => $password], $request->boolean('remember'))) {
                continue;
            }

            $request->session()->regenerate();
            RateLimiter::clear($key);

            foreach (array_diff(array_keys(self::GUARDS), [$guard]) as $otherGuard) {
                Auth::guard($otherGuard)->logout();
            }

            return $this->redirectionVersEspace($guard);
        }

        RateLimiter::hit($key);

        throw ValidationException::withMessages(['email' => 'Identifiants incorrects.']);
    }

    public function deconnecter(Request $request): RedirectResponse
    {
        foreach (array_keys(self::GUARDS) as $guard) {
            Auth::guard($guard)->logout();
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('Connexion')->with('success', 'Vous êtes déconnecté.');
    }

    private function redirectionVersEspace(string $guard): RedirectResponse
    {
        $user = Auth::guard($guard)->user();

        return match ($guard) {
            'admin' => to_route('Administrateur.tableau-de-bord'),
            'prof' => to_route('Professeur.tableau-de-bord', $user),
            default => to_route('Etudiant.tableau-de-bord', $user),
        };
    }
}
