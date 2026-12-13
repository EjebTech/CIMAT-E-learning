<?php

namespace App\Models;

use App\Models\Concerns\Trackable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Formation extends Model
{
    use HasFactory;
    use Trackable;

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
