<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Rendu extends Model
{
    protected $primaryKey = 'CodeRendu';

    protected $fillable = [
        'FichierRendu',
        'MatEtud',
        'CodeEval',
    ];
}
