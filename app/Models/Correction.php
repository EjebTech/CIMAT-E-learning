<?php

namespace App\Models;

use App\Models\Concerns\Trackable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Correction extends Model
{
    use Trackable;

    protected $primaryKey = 'CodeCorrection';

    protected $fillable = [
        'Note',
        'Commentaire',
        'CodeRendu',
        'MatProf',
        'MatAdmin',
    ];

    public function professeur(): BelongsTo
    {
        return $this->belongsTo(Professeur::class, 'MatProf', 'MatProf');
    }
}
