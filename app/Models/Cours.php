<?php

namespace App\Models;

use App\Models\Concerns\Trackable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Cours extends Model
{
    use HasFactory;
    use Trackable;

    protected $primaryKey = 'IdCours';

    protected $fillable = [
        'TitreCours',
        'DescCours',
        'TypeCours',
        'FichierCours',
        'UrlCours',
        'IdMod',
        'MatProf',
    ];

    public function module(): BelongsTo
    {
        return $this->belongsTo(Module::class, 'IdMod', 'IdMod');
    }

    public function professeur(): BelongsTo
    {
        return $this->belongsTo(Professeur::class, 'MatProf', 'MatProf');
    }
}
