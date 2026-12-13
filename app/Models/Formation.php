<?php

namespace App\Models;

use App\Models\Concerns\Trackable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Formation extends Model
{
    use HasFactory;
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

    public function modules(): BelongsToMany
    {
        return $this->belongsToMany(Module::class, 'formation_module', 'IdForm', 'IdMod');
    }
}
