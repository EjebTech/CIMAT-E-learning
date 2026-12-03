<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Correction extends Model
{
    protected $primaryKey = 'CodeCorrection';

    protected $fillable = [
        'Note',
        'Commentaire',
        'CodeRendu',
        'MatProf',
    ];
}
