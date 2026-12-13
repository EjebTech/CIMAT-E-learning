<?php

namespace App\Models;

use App\Models\Concerns\Trackable;
use Illuminate\Database\Eloquent\Model;

class Correction extends Model
{
    use Trackable;

    protected $primaryKey = 'CodeCorrection';

    protected $fillable = [
        'Note',
        'Commentaire',
        'CodeRendu',
        'MatProf',
    ];
}
