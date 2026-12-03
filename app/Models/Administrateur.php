<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Administrateur extends Model
{
    protected $primaryKey = 'MatAdmin';

    protected $fillable = [
        'FNameAdmin',
        'LNameAdmin',
        'EmailAdmin',
        'PhoneAdmin',
        'PasswordAdmin',
        'StatusAdmin',
        'RoleAdmin',
    ];

    protected $hidden = [
        'PasswordAdmin',
    ];
}
