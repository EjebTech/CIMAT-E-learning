<?php

namespace Tests\Concerns;

use App\Models\Administrateur;
use App\Models\Etudiant;
use App\Models\Professeur;

/**
 * Avant chaque requête, connecte le compte du bon rôle pour l'espace visé par l'URL :
 * l'administrateur pour /Admin, l'étudiant ou le professeur dont le matricule figure dans l'URL.
 * Les middlewares de protection restent actifs ; seul l'utilisateur de test est posé.
 */
trait ConnecteSelonEspace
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

        if ($path === 'Admin' || str_starts_with($path, 'Admin/')) {
            $this->actingAsAdmin(new Administrateur(['MatAdmin' => 1, 'NomAdmin' => 'Admin', 'PrenomAdmin' => 'Test', 'EmailAdmin' => 'admin@example.test']));
        } elseif (preg_match('#^Student/(\d+)(/|$)#', $path, $matches) === 1) {
            $this->actingAsStudent(Etudiant::find((int) $matches[1]) ?? new Etudiant);
        } elseif (preg_match('#^Teacher/(\d+)(/|$)#', $path, $matches) === 1) {
            $this->actingAsTeacher(Professeur::find((int) $matches[1]) ?? new Professeur);
        }

        return parent::call($method, $uri, $parameters, $cookies, $files, $server, $content);
    }
}
