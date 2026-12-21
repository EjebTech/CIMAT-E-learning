<?php

namespace App\Models;

use App\Models\Concerns\Searchable;
use App\Models\Concerns\Trackable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Formation extends Model
{
    use HasFactory;
    use Searchable;
    use Trackable;

    protected $primaryKey = 'IdForm';

    protected $fillable = [
        'NomForm',
        'DescForm',
    ];

    public function groupes()
    {
        return $this->hasMany(Groupe::class, 'IdForm', 'IdForm');
    }

    public function etudiants(): HasMany
    {
        return $this->hasMany(Etudiant::class, 'formation_id', 'IdForm');
    }

    public function modules(): BelongsToMany
    {
        return $this->belongsToMany(Module::class, 'formation_module', 'IdForm', 'IdMod');
    }
}
