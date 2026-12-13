<?php

namespace App\Models;

use App\Models\Concerns\Trackable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Groupe extends Model
{
    use HasFactory;
    use Trackable;

    protected $primaryKey = 'IdGroupe';

    protected $fillable = [
        'NomGroupe',
        'DescGroupe',
        'IdForm',
        'SessionInscription',
    ];

    public function formation(): BelongsTo
    {
        return $this->belongsTo(Formation::class, 'IdForm', 'IdForm');
    }

    public function cours(): BelongsToMany
    {
        return $this->belongsToMany(Cours::class, 'cours_groupe', 'IdGroupe', 'IdCours');
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class, 'IdGroupe', 'IdGroupe');
    }

    public function professeurs(): BelongsToMany
    {
        return $this->belongsToMany(Professeur::class, 'groupe_professeur', 'IdGroupe', 'MatProf')
            ->withPivot('IdMod');
    }

    public function etudiants(): BelongsToMany
    {
        return $this->belongsToMany(Etudiant::class, 'etudiant_groupe', 'IdGroupe', 'MatEtud')
            ->withPivot(['DateDebut', 'DateFin']);
    }

    /**
     * Étudiants qui n'ont pas quitté le groupe.
     */
    public function etudiantsActuels(): BelongsToMany
    {
        return $this->etudiants()->wherePivotNull('DateFin');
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
