<?php

namespace App\Models;

use App\Models\Concerns\Searchable;
use App\Models\Concerns\Trackable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Module extends Model
{
    use Searchable;
    use Trackable;

    protected $primaryKey = 'IdMod';

    protected $fillable = [
        'NomMod',
    ];

    public function formations(): BelongsToMany
    {
        return $this->belongsToMany(Formation::class, 'formation_module', 'IdMod', 'IdForm');
    }
}
