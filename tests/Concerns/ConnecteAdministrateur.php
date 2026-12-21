<?php

namespace Tests\Concerns;

use App\Models\Administrateur;
use Illuminate\Support\Facades\Auth;

/**
 * Avant chaque requête vers /Admin, connecte un administrateur de test (le matricule 1) si aucun n'est déjà connecté.
 * La protection reste active ; les espaces étudiant et formateur se connectent avec actingAsStudent / actingAsTeacher.
 */
trait ConnecteAdministrateur
{
    /**
     * @param  string  $method
     * @param  string  $uri
     * @param  array<string, mixed>  $parameters
     * @param  array<string, mixed>  $cookies
     * @param  array<string, mixed>  $files
     * @param  array<string, mixed>  $server
     * @param  string|null  $content
     */
    public function call($method, $uri, $parameters = [], $cookies = [], $files = [], $server = [], $content = null)
    {
        $path = trim((string) parse_url($uri, PHP_URL_PATH), '/');

        if (($path === 'Admin' || str_starts_with($path, 'Admin/')) && ! Auth::guard('admin')->hasUser()) {
            $this->actingAsAdmin((new Administrateur)->forceFill(['MatAdmin' => 1, 'NomAdmin' => 'Admin', 'PrenomAdmin' => 'Test', 'EmailAdmin' => 'admin@example.test']));
        }

        return parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
    }
}
