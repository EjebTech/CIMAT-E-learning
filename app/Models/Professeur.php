<?php

namespace App\Models;

use App\Models\Concerns\Trackable;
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

    public function cours(): HasMany
    {
        return $this->hasMany(Cours::class, 'MatProf', 'MatProf');
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class, 'MatProf', 'MatProf');
    }

    /**
     * Rattache le professeur à un groupe sans retirer ses autres groupes.
     */
    public function rattacherAuGroupe(?int $idGroupe): void
    {
        if ($idGroupe !== null) {
            $this->groupes()->syncWithoutDetaching([$idGroupe]);
        }
    }

    public function getNomCompletAttribute(): string
    {
        return "{$this->PrenomProf} {$this->NomProf}";
    }
}
