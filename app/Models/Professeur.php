<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Professeur extends Model
{
    use HasFactory;

    protected $primaryKey = 'MatProf';

    protected $fillable = [
        'NomProf',
        'PrenomProf',
        'EmailProf',
        'TelProf',
        'MdpProf',
    ];

    protected $hidden = [
        'MdpProf',
    ];
}
