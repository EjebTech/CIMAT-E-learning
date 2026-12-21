<?php

namespace App\Models;

use App\Models\Concerns\Searchable;
use App\Models\Concerns\Trackable;
use Database\Factories\EvaluationFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Evaluation extends Model
{
    /** @use HasFactory<EvaluationFactory> */
    use HasFactory;

    use Searchable;
    use Trackable;

    protected $primaryKey = 'CodeEval';

    protected $fillable = [
        'TitreEval',
        'TypeEval',
        'Instructions',
        'FichierEval',
        'FichierCorrection',
        'IdMod',
        'MatProf',
        'IdGroupe',
        'DateEcheance',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'DateEcheance' => 'datetime',
        ];
    }

    /**
     * Recherche par titre ou matière, type (exercice/devoir) et matière.
     */
    public function scopeFiltrer(Builder $query, ?string $search, ?string $type, ?int $moduleId): void
    {
        $query
            ->when($search, fn (Builder $query) => $query->recherche($search, ['TitreEval'], ['module' => ['NomMod']]))
            ->when($type, fn (Builder $query) => $query->whereRaw('LOWER(TypeEval) = ?', [$type]))
            ->when($moduleId, fn (Builder $query) => $query->where('IdMod', $moduleId));
    }

    /**
     * Statut pour un apprenant : corrigé (fichier publié) ou noté (rendu corrigé par un formateur).
     */
    public function scopeSelonStatutApprenant(Builder $query, ?string $status, string $matEtud): void
    {
        $hasGradedSubmission = fn (Builder $query) => $query->whereHas(
            'rendus',
            fn (Builder $rendus) => $rendus->where('MatEtud', $matEtud)->has('correction')
        );

        match ($status) {
            'corrige' => $query->whereNotNull('FichierCorrection'),
            'pas-corrige' => $query->whereNull('FichierCorrection'),
            'note' => $hasGradedSubmission($query),
            'pas-note' => $query->whereDoesntHave('rendus', fn (Builder $rendus) => $rendus->where('MatEtud', $matEtud)->has('correction')),
            default => null,
        };
    }

    /**
     * Un exercice a le type « exercice » ; tout autre type est un devoir.
     */
    public function estExercice(): bool
    {
        return mb_strtolower($this->TypeEval) === 'exercice';
    }

    /**
     * Le délai de rendu est dépassé. Sans échéance, le rendu reste toujours possible.
     */
    public function estEchue(): bool
    {
        return $this->DateEcheance !== null && $this->DateEcheance->isPast();
    }

    /**
     * Le module de cette évaluation est clôturé dans son groupe : son formateur a terminé.
     */
    public function moduleEstCloture(): bool
    {
        return $this->groupe?->moduleCloture($this->IdMod === null ? null : (int) $this->IdMod) ?? false;
    }

    /**
     * Raison pour laquelle l'évaluation n'accepte plus aucune modification, de rendu ou de note : groupe terminé ou module clôturé.
     */
    public function messageDeBlocage(bool $espaceFormateur = false): ?string
    {
        if ($this->groupe?->estTermine()) {
            return Groupe::MESSAGE_TERMINE;
        }

        if ($this->moduleEstCloture()) {
            return $espaceFormateur ? Groupe::MESSAGE_PROFESSEUR_TERMINE : Groupe::MESSAGE_MODULE_CLOTURE;
        }

        return null;
    }

    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class, 'IdMod', 'IdMod');
    }

    public function groupe(): BelongsTo
    {
        return $this->belongsTo(Groupe::class, 'IdGroupe', 'IdGroupe');
    }

    public function professeur(): BelongsTo
    {
        return $this->belongsTo(Professeur::class, 'MatProf', 'MatProf');
    }

    public function rendus(): HasMany
    {
        return $this->hasMany(Rendu::class, 'CodeEval', 'CodeEval');
    }
}
