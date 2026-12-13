<?php

namespace App\Models;

use App\Models\Concerns\Trackable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Groupe extends Model
{
    use HasFactory;
    use Trackable;

    protected $primaryKey = 'IdGroupe';

    protected $fillable = [
        'NomGroupe',
        'DescGroupe',
        'IdForm',
    ];

    public function formation(): BelongsTo
    {
        return $this->belongsTo(Formation::class, 'IdForm', 'IdForm');
    }

    public function evaluations(): HasMany
    {
        return $this->hasMany(Evaluation::class, 'IdGroupe', 'IdGroupe');
    }

    public function professeurs(): BelongsToMany
    {
        return $this->belongsToMany(Professeur::class, 'groupe_professeur', 'IdGroupe', 'MatProf');
    }

    public function etudiants(): BelongsToMany
    {
        return $this->belongsToMany(Etudiant::class, 'etudiant_groupe', 'IdGroupe', 'MatEtud')
            ->withPivot(['DateDebut', 'DateFin']);
    }
}
