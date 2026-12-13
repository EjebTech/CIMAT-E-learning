<?php

namespace App\Models;

use App\Models\Concerns\Trackable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Professeur extends Model
{
    use HasFactory;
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
    ];

    public function specialite(): BelongsTo
    {
        return $this->belongsTo(Module::class, 'IdMod', 'IdMod');
    }

    public function groupes(): BelongsToMany
    {
        return $this->belongsToMany(Groupe::class, 'groupe_professeur', 'MatProf', 'IdGroupe')
            ->withPivot('IdMod');
    }

    /**
     * Groupes où le professeur enseigne son module : les seuls auxquels ses cours peuvent être envoyés.
     *
     * @return Collection<int, Groupe>
     */
    public function groupesDeSonModule(): Collection
    {
        return $this->IdMod === null ? new Collection : $this->groupes->where('pivot.IdMod', $this->IdMod)->values();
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
     * Un contenu lié à un groupe quitté reste consultable, sans pouvoir être modifié.
     */
    public function peutModifierEvaluation(Evaluation $evaluation): bool
    {
        return $evaluation->IdGroupe === null || $this->groupes->contains('IdGroupe', $evaluation->IdGroupe);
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
