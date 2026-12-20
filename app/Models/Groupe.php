<?php

namespace App\Models;

use App\Models\Concerns\HasSessionLibelle;
use App\Models\Concerns\Searchable;
use App\Models\Concerns\Trackable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Groupe extends Model
{
    use HasFactory;
    use HasSessionLibelle;
    use Searchable;
    use Trackable;

    protected $primaryKey = 'IdGroupe';

    protected $fillable = [
        'NomGroupe',
        'DescGroupe',
        'IdForm',
        'SessionInscription',
        'SessionFin',
    ];

    /**
     * Seule définition d'un groupe « en cours » : sa session est le mois actuel.
     *
     * @param  Builder<Groupe>  $query
     */
    public function scopeEnCours(Builder $query): void
    {
        $query->where('SessionInscription', now()->format('Y-m'));
    }

    /**
     * Même critère que le scope enCours(), sur un groupe déjà chargé.
     */
    public function estEnCours(): bool
    {
        return $this->SessionInscription === now()->format('Y-m');
    }

    /**
     * Période du groupe en toutes lettres : « Décembre 2026 – février 2027 », ou la seule session de début.
     */
    public function periodeLibelle(): ?string
    {
        $start = $this->session_libelle;

        if ($start === null || $this->SessionFin === null || $this->SessionFin === $this->SessionInscription) {
            return $start;
        }

        $end = Carbon::createFromFormat('!Y-m', $this->SessionFin)->locale('fr')->translatedFormat('F Y');

        return $start.' – '.$end;
    }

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
     * Sessions existantes dont le texte affiché (« mars 2027 ») ou brut (« 2027-03 ») contient le mot cherché.
     *
     * @return array<int, string>
     */
    public static function sessionsCorrespondant(string $word): array
    {
        return self::query()->whereNotNull('SessionInscription')->distinct()->pluck('SessionInscription')
            ->filter(fn (string $session) => str_contains(
                self::normaliserRecherche($session.' '.(new self(['SessionInscription' => $session]))->session_libelle),
                $word
            ))
            ->values()
            ->all();
    }
}
