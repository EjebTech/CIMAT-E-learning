<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Administrateur extends Model
{
    protected $primaryKey = 'MatAdmin';

    protected $fillable = [
        'NomAdmin',
        'PrenomAdmin',
        'EmailAdmin',
        'TelAdmin',
        'MdpAdmin',
        'RoleAdmin',
    ];

    protected $hidden = [
        'MdpAdmin',
    ];
}
