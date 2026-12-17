<?php

namespace App\Models;

use App\Models\Concerns\Searchable;
use App\Models\Concerns\Trackable;
use Database\Factories\EvaluationFactory;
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
