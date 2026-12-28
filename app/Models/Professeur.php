<?php

namespace App\Models;

use App\Models\Concerns\Searchable;
use App\Models\Concerns\Trackable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Professeur extends Authenticatable
{
    use HasFactory;
    use Searchable;
    use Trackable;

    protected $primaryKey = 'MatProf';

    protected $fillable = [
        'NomProf',
        'PrenomProf',
        'EmailProf',
        'TelProf',
        'MdpProf',
        'IdMod',
    ];

    protected $hidden = [
        'MdpProf',
        'remember_token',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return ['DerniereConnexion' => 'datetime'];
    }

    public function getAuthPassword(): string
    {
        return $this->MdpProf;
    }

    public function getAuthPasswordName(): string
    {
        return 'MdpProf';
    }

    public function specialite(): BelongsTo
    {
        return $this->belongsTo(Module::class, 'IdMod', 'IdMod');
    }

    public function groupes(): BelongsToMany
    {
        return $this->belongsToMany(Groupe::class, 'groupe_professeur', 'MatProf', 'IdGroupe')
            ->withPivot(['IdMod', 'TermineLe']);
    }

    /**
     * Groupes du formateur dont le mois de début est arrivé : un groupe à venir reste invisible pour lui.
     *
     * @return BelongsToMany<Groupe, $this>
     */
    public function groupesVisibles(): BelongsToMany
    {
        return $this->groupes()->demarres();
    }

    /**
     * Le formateur a cliqué sur « Terminer » pour au moins un de ses groupes : le bilan lui est alors accessible.
     */
    public function aTermineUnGroupe(): bool
    {
        return $this->groupes()->wherePivotNotNull('TermineLe')->exists();
    }

    /**
     * Groupes où le professeur enseigne son module : les seuls auxquels ses cours peuvent être envoyés.
     *
     * @return Collection<int, Groupe>
     */
    public function groupesDeSonModule(): Collection
    {
        return $this->IdMod === null ? new Collection : $this->groupes->where('pivot.IdMod', $this->IdMod)->filter(fn (Groupe $groupe): bool => $groupe->estDemarre())->values();
    }

    public function cours(): HasMany
    {
        return $this->hasMany(Cours::class, 'MatProf', 'MatProf');
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class, 'MatProf', 'MatProf');
    }

    /**
     * Évaluations des couples (groupe, module) que le professeur enseigne aujourd'hui, quel qu'en soit
     * l'auteur : c'est la seule règle d'accès aux évaluations, à leurs rendus et à leurs corrections.
     *
     * @return Builder<Evaluation>
     */
    public function evaluationsAccessibles(): Builder
    {
        return Evaluation::query()->whereHas('groupe', fn (Builder $groupe) => $groupe->demarres())->whereExists(fn (QueryBuilder $query) => $query
            ->from('groupe_professeur')
            ->whereColumn('groupe_professeur.IdGroupe', 'evaluations.IdGroupe')
            ->whereColumn('groupe_professeur.IdMod', 'evaluations.IdMod')
            ->where('groupe_professeur.MatProf', $this->MatProf));
    }

    public function peutModifierCours(Cours $course): bool
    {
        return $course->groupes->isEmpty() || $course->groupes->intersect($this->groupes)->isNotEmpty();
    }

    /**
     * Supprimer un cours le retire à tous ses groupes : impossible s'il sert encore à un groupe quitté.
     */
    public function peutSupprimerCours(Cours $course): bool
    {
        return $course->groupes->diff($this->groupes)->isEmpty();
    }

    public function getNomCompletAttribute(): string
    {
        return "{$this->PrenomProf} {$this->NomProf}";
    }
}
