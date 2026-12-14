<?php

namespace App\Models;

use App\Models\Concerns\Searchable;
use App\Models\Concerns\Trackable;
use Illuminate\Database\Eloquent\Model;

class Administrateur extends Model
{
    use Searchable;
    use Trackable;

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

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'MdpAdmin' => 'hashed',
        ];
    }
}
