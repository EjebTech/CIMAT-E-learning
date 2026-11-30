<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Administrator extends Model
{
    //
    protected $primaryKey = 'MatAdmin';
    protected $fillable = [
        'FNameAdmin',
        'LNameAdmin',
        'EmailAdmin',
        'PhoneAdmin',
        'PasswordAdmin',
        'RoleAdmin',
    ];
}
