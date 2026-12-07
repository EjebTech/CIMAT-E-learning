<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Formation extends Model
{
    use HasFactory;

    protected $primaryKey = 'IdForm';

    protected $fillable = [
        'NomForm',
        'DescForm',
    ];

    public function groupes()
    {
        return $this->hasMany(Groupe::class, 'IdForm', 'IdForm');
    }
}
