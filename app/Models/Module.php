<?php

namespace App\Models;

use App\Models\Concerns\Trackable;
use Illuminate\Database\Eloquent\Model;

class Module extends Model
{
    use Trackable;

    protected $primaryKey = 'IdMod';

    protected $fillable = [
        'NomMod',
    ];
}
