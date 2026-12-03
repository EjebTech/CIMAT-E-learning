<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Module extends Model
{
    protected $primaryKey = 'IdMod';

    protected $fillable = [
        'FNameMod',
        'DescMod',
        'DurationMod',
        'IdFormation',
    ];
}
