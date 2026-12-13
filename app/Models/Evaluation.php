<?php

namespace App\Models;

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

    use Trackable;

    protected $primaryKey = 'CodeEval';

    protected $fillable = [
        'TitreEval',
        'TypeEval',
        'NoteMaxEval',
        'Instructions',
        'FichierEval',
        'IdCours',
        'MatProf',
        'IdGroupe',
    ];

    public function cours(): BelongsTo
    {
        return $this->belongsTo(Cours::class, 'IdCours', 'IdCours');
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
