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
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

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
        'TermineLe',
    ];

    public const MESSAGE_TERMINE = 'Ce groupe est terminé.';

    protected function casts(): array
    {
        return ['TermineLe' => 'datetime'];
    }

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

    /**
     * Un groupe devient inactif quand tous ses formateurs ont terminé.
     */
    public function estTermine(): bool
    {
        return $this->TermineLe !== null;
    }

    /**
     * @param  Builder<Groupe>  $query
     */
    public function scopeActifs(Builder $query): void
    {
        $query->whereNull('groupes.TermineLe');
    }

    /**
     * Formateurs ayant cliqué sur « Terminer » et nombre de formateurs affectés.
     *
     * @return array{termines: int, total: int}
     */
    public function progressionFormateurs(): array
    {
        $assignments = DB::table('groupe_professeur')->where('IdGroupe', $this->IdGroupe)->pluck('TermineLe');

        return ['termines' => $assignments->filter()->count(), 'total' => $assignments->count()];
    }

    /**
     * Clôture le groupe quand tous les formateurs affectés (au moins un) ont terminé, et fige le bilan de chaque membre actuel.
     */
    public function cloturerSiTousOntTermine(): bool
    {
        $isClosed = DB::transaction(function (): bool {
            $group = self::query()->lockForUpdate()->find($this->IdGroupe);

            if ($group === null || $group->estTermine()) {
                return false;
            }

            $assignments = DB::table('groupe_professeur')->where('IdGroupe', $group->IdGroupe)->lockForUpdate()->pluck('TermineLe');

            if ($assignments->isEmpty() || $assignments->contains(null)) {
                return false;
            }

            $group->update(['TermineLe' => now()]);

            foreach ($group->moyennesDesMembres() as $studentId => $average) {
                $group->etudiants()->updateExistingPivot($studentId, [
                    'Moyenne' => $average,
                    'Resultat' => self::resultatPour($average),
                ]);
            }

            return true;
        });

        if ($isClosed) {
            $this->refresh();
        }

        return $isClosed;
    }

    /**
     * Moyenne sur 20 de chaque membre actuel : somme des notes sur les évaluations du groupe (éventuellement d'un seul module)
     * divisée par leur nombre. Une évaluation sans note compte 0 ; sans évaluation, la moyenne est nulle.
     *
     * @return Collection<int, float|null>
     */
    public function moyennesDesMembres(?int $moduleId = null): Collection
    {
        $evaluationIds = $this->evaluations()->when($moduleId !== null, fn (Builder $query) => $query->where('IdMod', $moduleId))->pluck('CodeEval');
        $memberIds = $this->etudiantsActuels()->pluck('etudiants.MatEtud');

        if ($evaluationIds->isEmpty()) {
            return $memberIds->mapWithKeys(fn (int $id): array => [$id => null]);
        }

        $totals = Rendu::query()
            ->join('corrections', 'corrections.CodeRendu', '=', 'rendus.CodeRendu')
            ->whereIn('rendus.CodeEval', $evaluationIds)
            ->whereIn('rendus.MatEtud', $memberIds)
            ->selectRaw('rendus.MatEtud as matricule, SUM(corrections.Note) as total')
            ->groupBy('rendus.MatEtud')
            ->pluck('total', 'matricule');

        return $memberIds->mapWithKeys(fn (int $id): array => [
            $id => round((float) ($totals[$id] ?? 0) / $evaluationIds->count(), 2),
        ]);
    }

    /**
     * « reussi » à partir de 10 sur 20, « echoue » en dessous, rien sans moyenne.
     */
    public static function resultatPour(?float $average): ?string
    {
        if ($average === null) {
            return null;
        }

        return $average >= 10 ? 'reussi' : 'echoue';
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
            ->withPivot(['IdMod', 'TermineLe']);
    }

    public function etudiants(): BelongsToMany
    {
        return $this->belongsToMany(Etudiant::class, 'etudiant_groupe', 'IdGroupe', 'MatEtud')
            ->withPivot(['DateDebut', 'DateFin', 'Moyenne', 'Resultat']);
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
