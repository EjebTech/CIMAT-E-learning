<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Group extends Model
{
    //
    use HasFactory;

    protected $primaryKey = 'IdGroup';

    protected $fillable = [
        'nomGroup',
        'DescGroup',
        'IdFormation',
    ];
}
