<?php

namespace App\Models\Concerns;

use Illuminate\Support\Carbon;

trait HasSessionLibelle
{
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
