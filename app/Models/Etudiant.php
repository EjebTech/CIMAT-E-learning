<?php

namespace App\Models;

use App\Models\Concerns\Trackable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Etudiant extends Model
{
    use HasFactory;
    use Trackable;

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

    public function groupes(): BelongsToMany
    {
        return $this->belongsToMany(Groupe::class, 'etudiant_groupe', 'MatEtud', 'IdGroupe')
            ->withPivot(['DateDebut', 'DateFin']);
    }
}
