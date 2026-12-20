<?php

namespace App\Models\Concerns;

use Illuminate\Support\Carbon;

trait HasSessionLibelle
{
    /**
     * Années proposées dans les formulaires : de l'année en cours à $derniereAnnee (2030 par défaut), puis sur cinq ans au-delà.
     *
     * @return array<int, int>
     */
    public static function anneesDeSession(int $derniereAnnee = 2030): array
    {
        $year = now()->year;

        return range($year, $year <= $derniereAnnee ? $derniereAnnee : $year + 4);
    }

    /**
     * Session en toutes lettres, par exemple « Janvier 2026 ».
     */
    public function getSessionLibelleAttribute(): ?string
    {
        if ($this->SessionInscription === null) {
            return null;
        }

        return ucfirst(Carbon::createFromFormat('!Y-m', $this->SessionInscription)->locale('fr')->translatedFormat('F Y'));
    }
}
