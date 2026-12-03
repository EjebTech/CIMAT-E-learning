<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Etudiant extends Model
{
    use HasFactory;

    protected $primaryKey = 'MatEtud';

    protected $fillable = [
        'NomEtud',
        'PrenomEtud',
        'EmailEtud',
        'TelEtud',
        'MdpEtud',
    ];

    protected $hidden = [
        'MdpEtud',
    ];
}
